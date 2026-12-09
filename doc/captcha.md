# 验证码（V3）

V1 验证码客户端 `Tobycroft\AossSdk\Captcha` 已从 SDK 移除（服务端 `/v1/captcha/*` 亦已下线）。
本版本只保留 V3 验证码：`Tobycroft\AossSdk\V3\Captcha`，对应 AossTGW 的
`POST /v3/captcha/create` 与 `POST /v3/captcha/verify`。

V3 采用凭证信封鉴权（`X-Aoss-Ts` / `X-Aoss-Kid` / `X-Aoss-Auth`），secret 不明文传输。
生成接口返回 JSON：图片位于 `data.image`（data URI），答案只保存在服务端，响应中不会下发。

## 包导入与构造

```php
use Tobycroft\AossSdk\V3\Captcha;
use Tobycroft\AossSdk\CaptchaRet;

$captcha = new Captcha('your-v3-secret');       // 留空 baseUrl 时复用 Aoss::$remote_url
$captcha = new Captcha('your-v3-secret', 'https://your-aoss-host');
```

| 参数 | 说明 |
|------|------|
| `secret` | 后台「项目管理 v3」签发的凭证，同时作为信封密钥 |
| `baseUrl` | 可选，Aoss 站点根地址；留空使用 SDK 公用地址 |

## 支持的类型

| 类型 | 生成方法 | 校验方式 |
|------|---------|---------|
| 文本 / 数字 / 字母 / 中文 / 算术 | `text()` `number()` `letters()` `chinese()` `math()` | `check()` / `checkInTime()` |
| 视觉暂留 GIF | `gif()` | `check()`（答案按 kind 传入 verify） |
| 逐帧字符 GIF | `gifCharacter()` | `check()` |
| 心理视觉密码 GIF | `dynamic()` | `check()` |
| 点击验证码 | `click()` | `clickCheck()` |
| 滑块验证码 | `slide()` | `slideCheck()` |

`create()` / `verify()` 为通用方法，可直接传 `kind`。

## 快速示例

```php
$ident = 'login_' . bin2hex(random_bytes(16));

$ret = $captcha->number($ident, ['config' => ['length' => 4, 'expire' => 300]]);
if (!$ret->isSuccess()) {
    throw new RuntimeException((string)$ret->getError());
}
$data = $ret->getData();       // ['kind' => 'text', 'image' => 'data:image/png;base64,...', 'mime' => ..., 'expires_in' => 300]

// 用户提交 code 后校验
$ret = $captcha->check($ident, $_POST['code']);
if (!$ret->isSuccess()) {
    // 验证失败
}

// 限制在 120 秒内校验
$ret = $captcha->checkInTime($ident, $_POST['code'], 120);
```

点击与滑块：

```php
$ret = $captcha->click($ident);
$data = $ret->getData();       // image / tip / targets_count / bg_width / bg_height
$ret = $captcha->clickCheck($ident, [['x' => 100, 'y' => 80], ['x' => 200, 'y' => 120]]);

$ret = $captcha->slide($ident);
$data = $ret->getData();       // image / block / y / block_width / block_height / bg_width / bg_height
$ret = $captcha->slideCheck($ident, 168);
```

## 配置参数

`$options` 支持：

- `config`：`TuuzCaptcha.Config` 对象或 JSON 字符串，支持 `length`、`code_set`、`expire`、
  `use_zh`、`zh_set`、`font_size`、`use_curve`、`use_noise`、`math`、`dynamic`、`frames`、
  `fps`、`visibility`、`use_distort`、`bg` 等；键名支持 snake_case 与 lowerCamelCase。
- 扁平字段：`code_type`（text/number/letters/chinese/math）、`fast`、`strips`、`delay_ms`、
  `tolerance`、`second`。

常用默认值：`expire=1800` 秒，`strips=4`，`delay_ms=1000`，文字容差 `22`，滑块容差 `4`。
`second` 只在校验时生效，且不得超过 `expire`。

## 接口一览

```php
public function create(string $ident, string $kind, array $options = []): CaptchaRet
public function verify(string $ident, string $kind, mixed $answer, array $options = []): CaptchaRet
public function check(string $ident, string $code, array $options = []): CaptchaRet
public function checkInTime(string $ident, string $code, int $second, array $options = []): CaptchaRet
public function clickCheck(string $ident, array $clicks, array $options = []): CaptchaRet
public function slideCheck(string $ident, int $x, array $options = []): CaptchaRet
```

| HTTP 接口 | 用途 |
|-----------|------|
| `POST /v3/captcha/create` | 生成验证码，返回图片 data URI 与元信息 |
| `POST /v3/captcha/verify` | 校验答案；校验成功后答案即失效 |

## 迁移提示

- 旧代码 `new \Tobycroft\AossSdk\Captcha($token)` 需改为 `new \Tobycroft\AossSdk\V3\Captcha($secret)`。
- V1 的 `math()/number()/text()/gif_*()` 返回 GD 对象或二进制，V3 统一返回 `CaptchaRet`，图片在 `getData()['image']`。
- V1 的 `check_in_time()` 对应 V3 的 `checkInTime()`；`slide_check()/click_check()` 对应 `slideCheck()/clickCheck()`。
- 服务端 `/v1/login/get_captcha`、`/v1/login/get_captcha_64`、`/v1/login/verify_captcha`
  与 `/v1/captcha/*` 一并下线，统一改用 V3 的两个接口。
- `ident` 仍由调用方生成，同一项目内相同 ident 只会保留最新生成的答案。
