<?php

namespace Tobycroft\AossSdk\V3;

/**
 * V3 开放接口（AOSSTP8 /v3/ai/*）PHP 客户端
 *
 * 鉴权采用 V3 凭证信封（见 Envelope），一律通过请求头传递
 * X-Aoss-Ts / X-Aoss-Kid / X-Aoss-Auth，不使用 V1/V2 的 ?token= 明文方式。
 * 服务端虽兼容表单/查询串传参，本客户端只用新版请求头方式。
 *
 * 结构化字段（messages/tools/input/thinking 等）按服务端约定以
 * JSON 字符串提交；响应统一为 {code,data,echo}，code=0 时 data 为上游原样响应。
 *
 * 模型由接口决定，调用方不传 model：文本接口走 Agnes text_model，生图接口走 image_model。
 */
class Ai extends \Tobycroft\AossSdk\Aoss
{
    /** 服务端签发的 64 位十六进制凭证，同时作为信封密钥 */
    protected string $secret;
    protected string $baseUrl;

    /**
     * @param string $secret 由 AOSSTP8 后台签发，请通过配置注入，勿硬编码
     * @param string $baseUrl V3 开放接口域名根；留空则复用 SDK 公用地址 Aoss::$remote_url
     */
    public function __construct(string $secret, string $baseUrl = '')
    {
        $this->secret = $secret;
        $this->baseUrl = rtrim($baseUrl !== '' ? $baseUrl : $this->remote_url, '/');
    }

    /**
     * 对话补全 POST /v3/ai/chat/completions
     *
     * options 支持 temperature/max_tokens/top_p/stream/tools/tool_choice/
     * chat_template_kwargs。模型固定走服务端 text_model，无需传 model。
     * 开启推理（OpenAI 格式）：
     *   ['chat_template_kwargs' => ['enable_thinking' => true]]
     */
    public function chatCompletions(array $messages, array $options = []): AiRet
    {
        $post = ['messages' => self::jsonString($messages)];
        self::copyOptions($post, $options, ['temperature', 'max_tokens', 'top_p', 'stream', 'tool_choice']);
        self::copyJsonOptions($post, $options, ['tools', 'chat_template_kwargs']);
        return new AiRet($this->call('/v3/ai/chat/completions', $post));
    }

    /**
     * Responses API POST /v3/ai/responses/index
     *
     * $input 可为字符串或结构化消息；options 支持 instructions/temperature/
     * max_output_tokens/top_p/stream/chat_template_kwargs（推理开关同上）。模型固定走 text_model。
     */
    public function responses(mixed $input, array $options = []): AiRet
    {
        $post = ['input' => self::jsonString($input)];
        self::copyOptions($post, $options, ['instructions', 'temperature', 'max_output_tokens', 'top_p', 'stream']);
        self::copyJsonOptions($post, $options, ['chat_template_kwargs']);
        return new AiRet($this->call('/v3/ai/responses/index', $post));
    }

    /**
     * Messages API（Anthropic-compatible）POST /v3/ai/messages/index
     *
     * options 支持 system/temperature/max_tokens/top_p/stream/thinking/
     * chat_template_kwargs。模型固定走服务端 text_model，无需传 model。
     * 开启推理（Anthropic 格式，注意与 OpenAI 格式不同）：
     *   ['thinking' => ['type' => 'enabled', 'budget_tokens' => 2048]]
     */
    public function messages(array $messages, array $options = []): AiRet
    {
        $post = ['messages' => self::jsonString($messages)];
        self::copyOptions($post, $options, ['system', 'temperature', 'max_tokens', 'top_p', 'stream']);
        self::copyJsonOptions($post, $options, ['thinking', 'chat_template_kwargs']);
        return new AiRet($this->call('/v3/ai/messages/index', $post));
    }

    /**
     * 提交图片生成任务 POST /v3/ai/images/generations
     *
     * options 支持 size(1K-4K)/ratio/image(图生图输入数组)/extra_body(高级参数数组)。
     * 模型固定走服务端 image_model，无需传 model/model_type。提交立即返回 pending 任务，
     * 结果由 imageTask() 轮询，完成后返回 /file/ 临时地址。
     */
    public function imageGenerations(string $prompt, array $options = []): AiRet
    {
        return new AiRet($this->call('/v3/ai/images/generations', self::imagePost($prompt, $options)));
    }

    /**
     * 同步生成图片 POST /v3/ai/images/generate
     *
     * 阻塞到 Agnes 返回并入库，直接返回 /file/ 临时地址。
     * options 同 imageGenerations()：size(1K-4K)/ratio/image(数组)/
     * extra_body(数组)/return_base64(bool)/response_format(url|b64_json)。
     */
    public function imageGenerate(string $prompt, array $options = []): ImageTaskRet
    {
        return new ImageTaskRet($this->call('/v3/ai/images/generate', self::imagePost($prompt, $options)));
    }

    /**
     * 查询生图任务 POST /v3/ai/images/task
     *
     * 用 ImageTaskRet::isDone() 判断是否完成，getImageUrl() 取 /file/ 临时地址。
     */
    public function imageTask(string $taskId): ImageTaskRet
    {
        return new ImageTaskRet($this->call('/v3/ai/images/task', ['task_id' => $taskId]));
    }

    /** 生图参数转 V3 表单：结构化字段编码为 JSON 字符串 */
    private static function imagePost(string $prompt, array $options): array
    {
        $post = ['prompt' => $prompt];
        self::copyOptions($post, $options, ['size', 'ratio', 'response_format']);
        self::copyJsonOptions($post, $options, ['image', 'extra_body']);
        if (array_key_exists('return_base64', $options)) {
            $post['return_base64'] = $options['return_base64'] ? 'true' : 'false';
        }
        return $post;
    }

    /** 发起表单请求，返回原始响应字符串；网络错误抛异常 */
    protected function call(string $path, array $post): string
    {
        $ts = time();
        $headers = [
            'Content-Type: application/x-www-form-urlencoded',
            'X-Aoss-Ts: ' . $ts,
            'X-Aoss-Kid: ' . Envelope::kid($this->secret),
            'X-Aoss-Auth: ' . Envelope::seal($this->secret, $ts),
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . $path);
        self::apply_sni($ch, $this->baseUrl . $path);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        if ($response === false) {
            throw new \RuntimeException('V3 请求失败: ' . $error);
        }
        return $response;
    }

    /** 结构化字段编码为 JSON 字符串；已是字符串则原样返回 */
    private static function jsonString(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** 透传简单标量字段，仅复制 options 中实际存在的键 */
    private static function copyOptions(array &$post, array $options, array $keys): void
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $options)) {
                $post[$key] = $options[$key];
            }
        }
    }

    /** 结构化字段编码为 JSON 字符串后写入表单 */
    private static function copyJsonOptions(array &$post, array $options, array $keys): void
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $options)) {
                $post[$key] = self::jsonString($options[$key]);
            }
        }
    }
}
