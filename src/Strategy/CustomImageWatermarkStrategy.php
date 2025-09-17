<?php

namespace Script\Strategy;

use Script\Tool\TiledWatermark;

class CustomImageWatermarkStrategy implements WatermarkStrategy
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

        $logoImg = $settings['logo_img'];
        $rotateAngle = $settings['rotate_angle'];
        $no_tile = $settings['no_tile'];
        $position = $settings['position'];
        $offset_x = $settings['offset_x'];
        $offset_y = $settings['offset_y'];

        $config = [
            'draw_type' => 'img',
            'logo_img' => $logoImg,
            'draw_bg' => __DIR__ . '/../../static/image/tm.png', // 水印图片路径
            'rotate_angle' => $rotateAngle, //倾斜
            'tile' => empty($no_tile),        // 是否平铺
            'random_location' => $settings['random_location'] ?? false, // 随机位置偏移
            'position' => $position, // 固定位置 (非平铺时生效)
            'offset_x' => $offset_x,       // X轴偏移
            'offset_y' => $offset_y,       // Y轴偏移
            'photo_name' => $outputPath ?? __DIR__ . '/../../static/background/' . time() . rand(10, 100) . '.png',
        ];

        $waterMarker->okIsRun($config);

        return $config['photo_name'];
    }
}