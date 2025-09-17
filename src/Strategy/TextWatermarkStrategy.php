<?php

namespace Script\Strategy;

use Script\Tool\TiledWatermark;

class TextWatermarkStrategy implements WatermarkStrategy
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

        $textConfig = [
            'draw_type' => 'txt',
            'draw_bg' => __DIR__ . '/../../static/image/tm.png', // 背景图片（要加水印的原始图）
            'font_file' => __DIR__ . '/../../static/font/msyh.ttf', // 字体文件路径 (.ttf)
            'rotate_angle' => 45,  // 旋转角度 (例：45° 斜体效果)
            'random_location' => true,  // 是否随机位置 (true = 随机, false = 按 position 定位)
            'watermark_text' => $settings['text'],  // 水印文字内容
            'text_rgb' => 211, // 文本颜色 (支持 int 或 "r,g,b")
            'shadow' => false, // 是否启用阴影
            'shadow_rgb' => '0,0,0', // 阴影颜色
            'shadow_offset' => 3, // 阴影偏移像素
            'font_size' => 18, // 字体大小 (单位: pt)
            'photo_name' => $outputPath ?? __DIR__ . '/../../static/background/' . time() . rand(10, 100) . '.png',
        ];

        $waterMarker->okIsRun($textConfig);

        return $textConfig['photo_name'];
    }
}