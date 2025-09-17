# DocMark - PDF & Image Watermark Tool

**DocMark** 是一款基于 PHP 的 PDF 与图片水印处理工具，支持 CLI 命令操作和 Docker 容器化运行。它可以快速为 PDF 或图片文件添加文字或图片水印，支持平铺、旋转、阴影和自定义样式。

---

## 功能特点

1. **文字水印**
    - 支持单条或多条文字水印
    - 可自定义字体、字号、颜色、倾斜角度
    - 可开启文字阴影效果
    - 支持文字平铺或居中显示

2. **图片水印**
    - 支持 PNG、JPG 等格式水印
    - 可设置旋转角度
    - 支持单图模式或平铺模式

3. **PDF 兼容性处理**
    - 自动降级高版本 PDF（如 PDF 1.5+）为 PDF 1.4
    - 解决水印处理对高版本 PDF 不兼容的问题
    - 使用 Ghostscript (`gs`) 进行 PDF 降级和版本转换

4. **Docker 支持**
    - 完全容器化，无需在宿主机安装 PHP 或 Ghostscript
    - 支持后台运行并将日志输出到宿主机
    - 保证在不同环境中一致性

---

## Ghostscript 的作用

在处理 PDF 文件时，尤其是 PDF 1.5 或更高版本时，PHP 的 GD 或 Imagick 对某些 PDF 可能无法直接操作或加水印。

为保证兼容性，DocMark 会调用 **Ghostscript (`gs`)** 将高版本 PDF 转换为 **PDF 1.4**，确保水印操作可顺利执行。

---

## CLI 使用示例

### 1. 简单文字水印
```bash
php bin/start.php simple:text:mark ./static/input/qwer.pdf ./static/output/ --text=mark
```

### 2.简单图片水印

```bash
php bin/start.php simple:image:mark ./static/input/qwer.pdf ./static/output/ --image=./static/image/logo_test.png
```

### 3.自定义文字水印

```bash
php bin/start.php custom:text:mark ./static/input/qwer.pdf ./static/output/ --texts=七里香 --rotate=10 --font_size=50 --color=210 --shadow
```

### 4. 自定义图片水印
```bash
php bin/start.php custom:image:mark ./static/input/case.pdf ./static/output/ --image=./static/image/logo.png --rotate=30
```

## Docker 使用

### 构建镜像：
```bash
docker build -t docmark .
```

### Docker 命令示例：
```bash
docker run --rm -v $(pwd):/app -w /app docmark \
php bin/start.php simple:text:mark ./static/input/qwer.pdf ./static/output/ --text=猪猪侠
```