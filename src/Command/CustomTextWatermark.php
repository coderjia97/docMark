<?php

namespace Script\Command;

use Carbon\Carbon;
use Psr\Container\ContainerInterface;
use Script\Handle\PdfWatermarkGenerator;
use Script\Strategy\CustomTextWatermarkStrategy;
use Script\Strategy\TextWatermarkStrategy;
use Script\Tool\FileValidator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class CustomTextWatermark extends Command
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
        $this->setName('custom:text:mark')
            ->addArgument('sourcePath', InputArgument::REQUIRED, '原文件地址')
            ->addArgument('targetPath', InputArgument::REQUIRED, '目标地址')
            ->addOption(
                'texts',
                null,
                InputOption::VALUE_OPTIONAL,
                '水印内容，多文字可用,分隔',
                'docMark'
            )
            ->addOption(
                'rotate',
                null,
                InputOption::VALUE_OPTIONAL,
                '文字倾斜角度',
                45
            )
            ->addOption(
                'font_size',
                null,
                InputOption::VALUE_OPTIONAL,
                '文字字体大小',
                18
            )
            ->addOption(
                'color',
                null,
                InputOption::VALUE_OPTIONAL,
                '文字颜色，支持灰度或RGB数组',
                211
            )
            ->addOption(
                'shadow',
                null,
                InputOption::VALUE_NONE,
                '是否开启文字阴影'
            )
            ->addOption(
                'font_file',
                null,
                InputOption::VALUE_OPTIONAL,
                '自定义文字地址'
            )
            ->setDescription('自定义PDF文字水印，可传入多个文字')
            ->setHelp('自定义PDF文字水印');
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

        $texts = $input->getOption('texts');
        $texts = array_map('trim', explode(',', $texts));
        $texts = array_filter($texts, fn($t) => $t !== '');
        $rotate = $input->getOption('rotate');
        $fontSize = $input->getOption('font_size');
        $color = $input->getOption('color');
        $shadow = (bool)$input->getOption('shadow');
        $fontFile = $input->getOption('font_file');

        try {
            $this->check($sourcePath, $targetPath);
            $this->setStrategy($this->app->get(CustomTextWatermarkStrategy::class));
            $result = $this->addWatermark($sourcePath, $targetPath, [
                'texts' => $texts,
                'rotate_angle' => $rotate,
                'font_size' => $fontSize,
                'text_rgb' => $color,
                'shadow' => $shadow,
                'font_file' => $fontFile
            ]);
        } catch (\Throwable $e) {
            $output->writeln(Carbon::now()->toDateString() . $e->getMessage());
            return self::FAILURE;
        }

        $output->writeln(Carbon::now()->toDateString() . "：水印标记完成 文件地址：" . $result);
        return self::SUCCESS;
    }
}