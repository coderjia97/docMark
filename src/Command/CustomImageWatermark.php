<?php

namespace Script\Command;

use Carbon\Carbon;
use Psr\Container\ContainerInterface;
use Script\Handle\PdfWatermarkGenerator;
use Script\Strategy\CustomImageWatermarkStrategy;
use Script\Tool\FileValidator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class CustomImageWatermark extends Command
{
    use FileValidator;
    use PdfWatermarkGenerator;

    /**
     * @param ContainerInterface $app
     */
    public function __construct(
        private ContainerInterface $app
    )
    {
        parent::__construct();
    }

    /**
     * @return void
     */
    protected function configure(): void
    {
        $this->setName('custom:image:mark')
            ->addArgument('sourcePath', InputArgument::REQUIRED, '原文件地址')
            ->addArgument('targetPath', InputArgument::REQUIRED, '目标地址')
            ->addOption(
                'image',
                null,
                InputOption::VALUE_OPTIONAL,
                '水印图片地址',
                __DIR__ . '/../../static/image/logo.png'
            )
            ->addOption(
                'rotate',
                null,
                InputOption::VALUE_OPTIONAL,
                '水印倾斜角度',
                10
            )
            ->addOption(
                'no_tile',
                null,
                InputOption::VALUE_NONE,
                '关闭平铺水印'
            )
            ->addOption(
                'position',
                null,
                InputOption::VALUE_OPTIONAL,
                '单图模式水印位置 center|top-left|top-right|bottom-left|bottom-right',
                'center'
            )
            ->addOption(
                'offset_x',
                null,
                InputOption::VALUE_OPTIONAL,
                'X轴偏移',
                0
            )
            ->addOption(
                'offset_y',
                null,
                InputOption::VALUE_OPTIONAL,
                'Y轴偏移',
                0
            )
            ->setDescription('自定义图片水印，可控制平铺、倾斜、透明度等参数')
            ->setHelp('自定义图片水印策略，支持单图或平铺模式，倾斜、透明度、缩放、位置及偏移量可配置');
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $sourcePath = $input->getArgument('sourcePath');
        $targetPath = $input->getArgument('targetPath');

        $logoImg = $input->getOption('image') ?? __DIR__ . '/../../static/image/logo.png';
        $rotate = (float)$input->getOption('rotate');
        $no_tile = (bool)$input->getOption('no_tile');
        $position = $input->getOption('position') ?? 'center';
        $offsetX = (int)$input->getOption('offset_x');
        $offsetY = (int)$input->getOption('offset_y');

        try {
            $this->check($sourcePath, $targetPath);

            $this->setStrategy($this->app->get(CustomImageWatermarkStrategy::class));
            $result = $this->addWatermark($sourcePath, $targetPath, [
                'logo_img' => $logoImg,
                'rotate_angle' => $rotate,
                'no_tile' => $no_tile,
                'position' => $position,
                'offset_x' => $offsetX,
                'offset_y' => $offsetY,
            ]);

        } catch (\Throwable $e) {
            $output->writeln(Carbon::now()->toDateString() . " 错误：" . $e->getMessage());
            return self::FAILURE;
        }

        $output->writeln(Carbon::now()->toDateString() . "：水印生成完成，文件地址：" . $result);
        return self::SUCCESS;
    }
}