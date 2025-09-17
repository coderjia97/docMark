<?php

namespace Script\Strategy;

use Script\Tool\TiledWatermark;

class ImageWatermarkStrategy implements WatermarkStrategy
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

        $config = [
            'draw_type' => 'img',
            'logo_img' => $settings['logo_img'],
            'draw_bg' => __DIR__ . '/../../static/image/tm.png', // 水印图片路径
            'rotate_angle' => $settings['rotate_angle'] ?? 10, //倾斜
            'opacity' => $settings['opacity'] ?? 40,       // 水印透明度 (0-100)
            'scale' => $settings['scale'] ?? 0.5,        // 缩放比例 (1=原始大小, 0.5=缩小一半)
            'tile' => $settings['tile'] ?? true,        // 是否平铺
            'margin' => $settings['margin'] ?? 120,       // 平铺时的间距(像素)
            'random_location' => $settings['random_location'] ?? false, // 随机位置偏移
            'position' => $settings['position'] ?? 'center', // 固定位置 (非平铺时生效)
            'offset_x' => $settings['offset_x'] ?? 0,       // X轴偏移
            'offset_y' => $settings['offset_y'] ?? 0,       // Y轴偏移
            'photo_name' => $outputPath ?? __DIR__ . '/../../static/background/' . time() . rand(10, 100) . '.png',
        ];


        $waterMarker->okIsRun($config);

        return $config['photo_name'];
    }
}