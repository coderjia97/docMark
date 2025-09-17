<?php

namespace Script\Tool;

class TiledWatermark
{
    private static ?TiledWatermark $_instance = null;

    private bool $use_size_array = true;
    private bool $is_run = false;
    private int $horizontal = 300;
    private int $vertical = 300;

    /** @var array<string, mixed> */
    private array $all_config = [];

    private array $size_array = [
        320 => [12, 120, 55],
        480 => [13, 130, 60],
        700 => [14, 140, 80],
        1200 => [18, 180, 100],
        1900 => [26, 280, 120],
        2500 => [36, 430, 180],
        3200 => [52, 630, 260],
        'max_size' => [66, 730, 280],
    ];

    private static array $mime_types = [
        2 => ['jpeg', '.jpg'],
        3 => ['png', '.png']
    ];

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    public static function getInstance(): self
    {
        if (!self::$_instance instanceof self) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /** @var string */
    private string $image_path;
    /** @var string */
    private string $image_type_name;
    /** @var array<int, int|string> */
    private array $tmp_data = [];
    private int $img_w = 0;
    private int $img_h = 0;

    /** @var array<int, int|string> */
    private array $logo_tmp_data = [];
    private int $logo_w = 0;
    private int $logo_h = 0;

    private int $font_size = 12;
    private string $out_image_mime = '';

    private function ckeckImage(string $image_path_type = 'bg'): void
    {
        $this->image_type_name = $image_path_type === 'bg' ? '背景' : 'logo';
        $this->image_path = $image_path_type === 'bg'
            ? $this->all_config['draw_bg']
            : $this->all_config['logo_img'];

        if (!$this->image_path || !is_file($this->image_path)) {
            trigger_error($this->image_type_name . '图片不存在！"' . $this->image_path . '"', E_USER_ERROR);
        }

        $tmp_data = getimagesize($this->image_path);
        if (!isset($tmp_data[0], $tmp_data[1]) || $tmp_data[0] < 1 || $tmp_data[1] < 1) {
            trigger_error('路径：' . $this->image_path . '无效或已损毁的' . $this->image_type_name . '图片！', E_USER_ERROR);
        }

        if (!isset($tmp_data[2], self::$mime_types[$tmp_data[2]][0])) {
            trigger_error('路径：' . $this->image_path . '不被允许的' . $this->image_type_name . '图片类型！', E_USER_ERROR);
        }

        if ($this->image_type_name === '背景') {
            $this->tmp_data = $tmp_data;
            [$this->img_w, $this->img_h] = [$tmp_data[0], $tmp_data[1]];
        } else {
            $this->logo_tmp_data = $tmp_data;
            [$this->logo_w, $this->logo_h] = [$tmp_data[0], $tmp_data[1]];
        }
    }

    private function initialize(): void
    {
        if ($this->is_run) {
            return;
        }

        $this->ckeckImage('bg');

        if (!function_exists('getimagesize')) {
            trigger_error(__CLASS__ . '运行依赖GD库，请检查扩展是否安装或加载！', E_USER_ERROR);
        }

        if ($this->all_config['draw_type'] === 'img') {
            $this->ckeckImage('logo');
        } else {
            if (!is_file($this->all_config['font_file'])) {
                trigger_error('字体文件不存在！', E_USER_ERROR);
            }
            if (empty($this->all_config['text_rgb'])) {
                $this->all_config['text_rgb'] = 'x0b4';
            }
            if (!empty($this->all_config['shadow']) && empty($this->all_config['shadow_rgb'])) {
                $this->all_config['shadow_rgb'] = '0x00';
            }
            if (empty(trim($this->all_config['watermark_text']))) {
                trigger_error('无效的水印文字！', E_USER_ERROR);
            }
        }

        $this->is_run = true;
    }

    private function rgbStringToArray(string $rgb_string): array
    {
        $rgb = [0, 0, 0];

        if (strpos($rgb_string, ',') === false) {
            for ($i = 0; $i < 3; $i++) {
                $rgb[$i] = hexdec($rgb_string);
            }
        } else {
            $parts = explode(',', $rgb_string);
            if (count($parts) !== 3) {
                trigger_error('rgb参数不正确！', E_USER_ERROR);
            }
            $rgb = array_map(fn($v) => (int)trim($v), $parts);
        }

        return $rgb;
    }

    private function markPoints(array $points = [], int $p = 20, int $max_x = 0): array
    {
        static $i = 0;
        if (!empty($points)) {
            $i++;
            $rand = rand(0, count($points) - 1);
            if (isset($points[$rand])) {
                if (($points[$rand]['x'] < $max_x && $points[$rand]['y'] !== $p && $points[$rand]['y'] < $max_x) || $i >= 100) {
                    $points[$rand]['flag'] = true;
                } else {
                    return $this->markPoints($points, $p, $max_x);
                }
            }
        }
        return $points;
    }

    public function okIsRun(array $config): bool
    {
        $this->all_config = $config;
        $this->initialize();

        $horizontal = $config['horizontal'] ?? $this->horizontal;
        $vertical = $config['vertical'] ?? $this->vertical;
        $fontSize = (int)($config['font_size'] ?? 0);

        if ($fontSize <= 0 && is_array($this->size_array) && count($this->size_array) > 0) {
            $img_max = max($this->img_w, $this->img_h);
            $font_set = false;
            foreach ($this->size_array as $size => $v) {
                if ($size === 'max_size') {
                    continue;
                }
                if ($img_max < (int)$size) {
                    $fontSize = (int)$v[0];
                    $horizontal = (int)$v[1];
                    $vertical = (int)$v[2];
                    $font_set = true;
                    break;
                }
            }
            if (!$font_set && isset($this->size_array['max_size'])) {
                $fontSize = (int)$this->size_array['max_size'][0];
                $horizontal = (int)$this->size_array['max_size'][1];
                $vertical = (int)$this->size_array['max_size'][2];
            }
        }

        $fontSize = max(1, $fontSize);
        $horizontal = max(1, (int)$horizontal);
        $vertical = max(1, (int)$vertical);

        if (!isset($this->tmp_data[2])) {
            throw new \RuntimeException('无法读取背景图片信息');
        }

        if ($this->tmp_data[2] === 3) { // png
            $img = imagecreatetruecolor($this->img_w, $this->img_h);
            $img_source = imagecreatefrompng($this->all_config['draw_bg']);
            imagealphablending($img, false);
            imagesavealpha($img, true);
            imagecopyresampled($img, $img_source, 0, 0, 0, 0, $this->img_w, $this->img_h, $this->img_w, $this->img_h);
            imagedestroy($img_source);
        } else {
            $fCreate = 'imagecreatefrom' . self::$mime_types[$this->tmp_data[2]][0];
            if (!function_exists($fCreate)) {
                throw new \RuntimeException('GD 不支持当前图片格式');
            }
            $img = $fCreate($this->all_config['draw_bg']);
        }

        $textRgb = $this->parseColor($this->all_config['text_rgb'] ?? 0);
        $shadowRgb = $this->parseColor($this->all_config['shadow_rgb'] ?? '0,0,0');

        $opacity = isset($this->all_config['opacity']) ? (int)$this->all_config['opacity'] : -1;
        if ($opacity >= 0 && $opacity <= 127) {
            $wm_color = imagecolorallocatealpha($img, $textRgb[0], $textRgb[1], $textRgb[2], $opacity);
            $wm_shadow_color = imagecolorallocatealpha($img, $shadowRgb[0], $shadowRgb[1], $shadowRgb[2], $opacity);
        } else {
            $wm_color = imagecolorallocate($img, $textRgb[0], $textRgb[1], $textRgb[2]);
            $wm_shadow_color = imagecolorallocate($img, $shadowRgb[0], $shadowRgb[1], $shadowRgb[2]);
        }

        $p = !empty($this->all_config['random_location']) ? rand(10, 100) : 25;
        $points = [];
        for ($x = $p; $x < $this->img_w; $x += $horizontal) {
            for ($y = $p; $y < $this->img_h; $y += $vertical) {
                $pt = ['x' => $x, 'y' => $y];
                if (!empty($this->all_config['shadow'])) {
                    $offset = (int)($this->all_config['shadow_offset'] ?? 3);
                    $pt['x2'] = $x + $offset;
                    $pt['y2'] = $y + $offset;
                }
                $points[] = $pt;
            }
        }

        switch ($this->all_config['draw_type']) {
            case 'txt':
                $angle = (float)($this->all_config['rotate_angle'] ?? 0);
                $fontFile = $this->all_config['font_file'] ?? '';
                if (!is_file($fontFile)) {
                    throw new \RuntimeException("字体文件不存在: {$fontFile}");
                }
                foreach ($points as $m) {
                    if (isset($m['x2'], $m['y2']) && !empty($this->all_config['shadow'])) {
                        imagettftext(
                            $img,
                            $fontSize,
                            $angle,
                            (int)$m['x2'],
                            (int)$m['y2'],
                            $wm_shadow_color,
                            $fontFile,
                            $this->all_config['watermark_text']
                        );
                    }
                    imagettftext(
                        $img,
                        $fontSize,
                        $angle,
                        (int)$m['x'],
                        (int)$m['y'],
                        $wm_color,
                        $fontFile,
                        $this->all_config['watermark_text']
                    );
                }
                break;

            case 'img':
                if (!isset($this->logo_tmp_data[2])) {
                    $this->logo_tmp_data = getimagesize($this->all_config['logo_img']);
                    $this->logo_w = $this->logo_tmp_data[0] ?? 0;
                    $this->logo_h = $this->logo_tmp_data[1] ?? 0;
                }

                $fLogoCreate = 'imagecreatefrom' . self::$mime_types[$this->logo_tmp_data[2]][0];
                $logoImg = $fLogoCreate($this->all_config['logo_img']);
                imagesavealpha($logoImg, true);

                // 旋转处理
                $rotateAngle = $this->all_config['rotate_angle'] ?? 0;
                if ($rotateAngle != 0) {
                    $logoImg = imagerotate($logoImg, $rotateAngle, imagecolorallocatealpha($logoImg, 0, 0, 0, 127));
                    imagesavealpha($logoImg, true);
                    $this->logo_w = imagesx($logoImg);
                    $this->logo_h = imagesy($logoImg);
                }

                $imgW = imagesx($img);
                $imgH = imagesy($img);

                if (!empty($this->all_config['tile'])) {
                    // 平铺模式
                    foreach ($points as $m) {
                        $destX = max(0, min((int)round($m['x']), $imgW - $this->logo_w));
                        $destY = max(0, min((int)round($m['y']), $imgH - $this->logo_h));
                        imagecopy($img, $logoImg, $destX, $destY, 0, 0, $this->logo_w, $this->logo_h);
                    }
                } else {
                    // 单图模式
                    if (!empty($this->all_config['logo_img']) && file_exists($this->all_config['logo_img'])) {
                        $this->logo_tmp_data = getimagesize($this->all_config['logo_img']);
                        $this->logo_w = $this->logo_tmp_data[0];
                        $this->logo_h = $this->logo_tmp_data[1];

                        $fLogoCreate = 'imagecreatefrom' . self::$mime_types[$this->logo_tmp_data[2]][0];
                        $logoImg = $fLogoCreate($this->all_config['logo_img']);
                        imagesavealpha($logoImg, true);

                        // 旋转
                        $rotateAngle = $this->all_config['rotate_angle'] ?? 0;
                        if ($rotateAngle != 0) {
                            $logoImg = imagerotate($logoImg, $rotateAngle, imagecolorallocatealpha($logoImg, 0, 0, 0, 127));
                            imagesavealpha($logoImg, true);
                            $this->logo_w = imagesx($logoImg);
                            $this->logo_h = imagesy($logoImg);
                        }

                        $imgW = imagesx($img);
                        $imgH = imagesy($img);

                        // 获取目标坐标
                        [$x, $y] = $this->getPosition($this->logo_w, $this->logo_h, $img);

                        $destX = max(0, min((int)round($x), $imgW - $this->logo_w));
                        $destY = max(0, min((int)round($y), $imgH - $this->logo_h));

                        imagecopy($img, $logoImg, $destX, $destY, 0, 0, $this->logo_w, $this->logo_h);
                        imagedestroy($logoImg);
                    } else {
                        throw new \RuntimeException("Logo 图片不存在或路径错误: " . ($this->all_config['logo_img'] ?? ''));
                    }
                }

                if (isset($logoImg)) {
                    imagedestroy($logoImg);
                }
                break;

            default:
                throw new \RuntimeException("不支持的 draw_type: " . ($this->all_config['draw_type'] ?? ''));
        }

        // 输出文件（PNG 保持透明）
        $outIsPng = ($this->tmp_data[2] === 3) || (isset($this->logo_tmp_data[2]) && $this->logo_tmp_data[2] === 3);
        if ($outIsPng) {
            imagepng($img, $this->all_config['photo_name']);
        } else {
            $outFunc = 'image' . self::$mime_types[$this->tmp_data[2]][0];
            $outFunc($img, $this->all_config['photo_name']);
        }

        imagedestroy($img);
        return true;
    }

    /**
     * 颜色解析器：支持 int / "r,g,b" / [r,g,b]，返回 [r,g,b] 三元组（每项 0~255）
     *
     * @param mixed $color
     * @return array<int,int,int>
     */
    private function parseColor(mixed $color): array
    {
        if (is_int($color)) {
            $v = max(0, min(255, $color));
            return [$v, $v, $v];
        }

        if (is_string($color)) {
            $parts = array_map('trim', explode(',', $color));
            if (count($parts) === 3) {
                return array_map(function ($c) {
                    $n = intval($c);
                    return max(0, min(255, $n));
                }, $parts);
            }
            if (is_numeric($color)) {
                $n = intval($color);
                return [$n, $n, $n];
            }
        }

        if (is_array($color)) {
            $parts = array_values($color);
            $r = intval($parts[0] ?? 0);
            $g = intval($parts[1] ?? $r);
            $b = intval($parts[2] ?? $r);
            return [max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b))];
        }

        return [0, 0, 0];
    }

    /**
     * 计算水印单图模式的坐标
     *
     * @param int $logoW 水印宽度
     * @param int $logoH 水印高度
     * @param resource $img 背景图片资源
     * @return array [x, y] 坐标
     */
    private function getPosition(int $logoW, int $logoH, $img): array
    {
        $imgW = imagesx($img);
        $imgH = imagesy($img);

        $position = $this->all_config['position'] ?? 'center';

        switch ($position) {
            case 'top-left':
                $x = 0;
                $y = 0;
                break;
            case 'top-right':
                $x = $imgW - $logoW;
                $y = 0;
                break;
            case 'bottom-left':
                $x = 0;
                $y = $imgH - $logoH;
                break;
            case 'bottom-right':
                $x = $imgW - $logoW;
                $y = $imgH - $logoH;
                break;
            case 'center':
            default:
                $x = ($imgW - $logoW) / 2;
                $y = ($imgH - $logoH) / 2;
                break;
        }

        $offsetX = $this->all_config['offset_x'] ?? 0;
        $offsetY = $this->all_config['offset_y'] ?? 0;
        $x += $offsetX;
        $y += $offsetY;

        $x = max(0, min((int)round($x), $imgW - $logoW));
        $y = max(0, min((int)round($y), $imgH - $logoH));

        return [$x, $y];
    }
}