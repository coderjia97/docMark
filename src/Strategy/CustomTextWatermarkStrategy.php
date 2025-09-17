<?php

namespace Script\Strategy;

use Script\Tool\TiledWatermark;

class CustomTextWatermarkStrategy implements WatermarkStrategy
{
    /**
     * @param string $sourcePath
     * @param string $targetPath
     * @param array $settings
     * @return string
     */
    public function apply(string $sourcePath, string $targetPath, array $settings = []): string
    {
        $waterMarker = TiledWatermark::getInstance();

        $texts = $settings['texts'];
        $rotateAngle = $settings['rotate_angle'];
        $fontSize = $settings['font_size'];
        $color = $settings['text_rgb'];
        $shadow = $settings['shadow'];
        $font_file = !empty($settings['font_file']) ? $settings['font_file'] : __DIR__ . '/../../static/font/msyh.ttf';

        $config = [
            'draw_type' => 'txt',
            'draw_bg' => __DIR__ . '/../../static/image/tm.png',
            'font_file' => $font_file,
            'rotate_angle' => $rotateAngle,
            'watermark_text' => implode(PHP_EOL, $texts),
            'text_rgb' => $color,
            'font_size' => $fontSize,
            'shadow' => $shadow,
            'shadow_rgb' => '0,0,0',
            'random_location' => false,
            'photo_name' => __DIR__ . '/../../static/background/' . time() . rand(10, 100) . '.png',
        ];

        $waterMarker->okIsRun($config);

        return $config['photo_name'];
    }
}