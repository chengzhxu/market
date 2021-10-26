<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  imageHelperService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/12/25 10:30
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Base\Services\BaseService;
use Ylyphp\Middle\Log;

class   ImageHelperService
{
    /**
     * 获取小程序招募海报
     * @param $params
     * @return array
     */
    public function getMiniPosterImage($params)
    {
        $parameter = [
            'masterImg' => [
                'thumb'  => $params['masterImg'],
                'left'   => 0,
                'top'    => 0,
                'width'  => 610,
                'height' => 836
            ],
            'avatar'    => [
                'thumb'  => $params['avatar'],
                'left'   => 30,
                'top'    => 30,
                'width'  => 110,
                'height' => 110
            ],
            'nickName'  => [
                'text'  => $params['nickName'],
                'left'  => 159,
                'top'   => 39,
                'size'  => 22,
                'color' => '#ffffff'
            ],
            'userInfo'  => [
                'text'  => $params['userInfo'],
                'left'  => 159,
                'top'   => 81,
                'size'  => 18,
                'color' => '#ffffff'
            ],
            'qrcode'    => [
                'thumb'  => $params['qrcode'],
                'left'   => 238,
                'top'    => 593,
                'width'  => 135,
                'height' => 135
            ]
        ];

        $localPath = $this->createMiniPosterImage($parameter);

        $qrCodeUrl = (new BaseService())->uploadImageByGw($localPath);
        unlink($localPath);

        if ( !$qrCodeUrl) {
            return ['code' => 62020, 'msg' => '图片上传失败请重试', 'data' => []];
        }

        return ['code' => 200, 'msg' => 'success', 'data' => ['posterUrl' => $qrCodeUrl]];
    }

    private function createMiniPosterImage($parameter)
    {
        $path = storage_path('mini/poster/');
        !file_exists($path) && mkdir($path, 0777, TRUE);

        $md5  = md5(json_encode($parameter));
        $file = $md5 . ".png";
        if ( !is_file($path . $file)) {
            set_time_limit(0);
            @ini_set("memory_limit", "256M");

            $target = imagecreatetruecolor(610, 836);
            $color  = imagecolorAllocate($target, 0, 0, 0);
            imagefill($target, 0, 0, $color);
            imagecopy($target, $target, 0, 0, 0, 0, 610, 836);
            $qrcode = preg_replace("/\\/0\$/i", "/96", $parameter["qrcode"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["qrcode"], $qrcode);
            $avatar = preg_replace("/\\/0\$/i", "/96", $parameter["avatar"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["avatar"], $avatar);
            $thumb  = preg_replace("/\\/0\$/i", "/96", $parameter["masterImg"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["masterImg"], $thumb);
            $target = $this->mergeText($target, $parameter["nickName"], $parameter["nickName"]["text"]);
            $target = $this->mergeText($target, $parameter["userInfo"], $parameter["userInfo"]["text"]);

            imagepng($target, $path . $file);
            imagedestroy($target);

        }

        $img = $path . $file;

        return $img;
    }

    /**
     * SFE销售获取小程序招募海报
     * @param $params
     * @return array
     */
    public function createSfeMiniPoster($params)
    {
        $parameter = [
            'masterImg' => [
                'thumb'  => $params['masterImg'],
                'left'   => 0,
                'top'    => 0,
                'width'  => 610,
                'height' => 836
            ],
            'qrcode'    => [
                'thumb'  => $params['qrcode'],
                'left'   => 238,
                'top'    => 593,
                'width'  => 135,
                'height' => 135
            ]
        ];

        $path = storage_path('mini/poster/');
        !file_exists($path) && mkdir($path, 0777, TRUE);

        $md5  = md5(json_encode($parameter));
        $file = $md5 . ".png";
        if ( !is_file($path . $file)) {
            set_time_limit(0);
            @ini_set("memory_limit", "256M");

            $target = imagecreatetruecolor(610, 836);
            $color  = imagecolorAllocate($target, 0, 0, 0);
            imagefill($target, 0, 0, $color);
            imagecopy($target, $target, 0, 0, 0, 0, 610, 836);
            $qrcode = preg_replace("/\\/0\$/i", "/96", $parameter["qrcode"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["qrcode"], $qrcode);
            $thumb  = preg_replace("/\\/0\$/i", "/96", $parameter["masterImg"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["masterImg"], $thumb);

            imagepng($target, $path . $file);
            imagedestroy($target);

        }

        $localPath = $path . $file;

        $qrCodeUrl = (new BaseService())->uploadImageByGw($localPath);
        if ( !$qrCodeUrl) {
            return ['code' => 62021, 'msg' => '图片上传失败请重试', 'data' => []];
        }
        unlink($localPath);

        return ['code' => 200, 'msg' => 'success', 'data' => ['posterUrl' => $qrCodeUrl]];
    }

    /**
     * 创建商城分销海报
     * @param array $params
     * @return array
     */
    public function createGoodsPoster(array $params)
    {
        $qrCode = $this->createQrcodeImg($params);

        $parameter = [
            'masterImg'    => [
                'thumb'  => $params['masterImg'],
                'left'   => 0,
                'top'    => 0,
                'width'  => 690,
                'height' => 990
            ],
            'avatar'       => [
                'thumb'  => $params['avatar'],
                'left'   => 80,
                'top'    => 82,
                'width'  => 94,
                'height' => 90
            ],
            'goodsImg'     => [
                'thumb'  => $params['goodsImg'],
                'left'   => 104,
                'top'    => 200,
                'width'  => 490,
                'height' => 490
            ],
            'qrcode'       => [
                'thumb'  => $qrCode,
                'left'   => 80.9,
                'top'    => 834.9,
                'width'  => 75,
                'height' => 75
            ],
            'nickName'     => [
                'text'  => $params['nickName'],
                'left'  => 202,
                'top'   => 90,
                'size'  => 23,
                'color' => '#333333'
            ],
            'summary'      => [
                'text'  => $params['summary'],
                'left'  => 336,
                'top'   => 134,
                'size'  => 18,
                'color' => '#666666'
            ],
            'summaryTwo'      => [
                'text'  => $params['summaryTwo'],
                'left'  => 202,
                'top'   => 164,
                'size'  => 18,
                'color' => '#666666'
            ],
            'recommend'    => [
                'text'  => "推荐理由:",
                'left'  => 227,
                'top'   => 134,
                'size'  => 18,
                'color' => '#FF4E6C'
            ],
            'icon'         => [
                'thumb'  => base_path('public') . "/xiaohongxin.png",
                'left'   => 202,
                'top'    => 134,
                'width'  => 23,
                'height' => 23
            ],
            'goodsTitle'   => [
                'text'  => $params['goodsTitle'],
                'left'  => 80,
                'top'   => 720,
                'size'  => 18,
                'color' => '#666666'
            ],
            'price'        => [
                'text'  => "¥" . $params['price'],
                'left'  => 498,
                'top'   => 718,
                'size'  => 26,
                'color' => '#FF4E6C'
            ],
            'originPrice'  => [
                'text'  => "¥" . $params['originPrice'],
                'left'  => 502,
                'top'   => 765,
                'size'  => 15,
                'color' => '#666666'
            ],
            'line'         => [
                'x1'    => 498,
                'y1'    => 772,
                'x2'    => 558,
                'y2'    => 772,
                'color' => '#666666'
            ],
            'separateLine' => [
                'x1'    => 467,
                'y1'    => 718,
                'x2'    => 467,
                'y2'    => 786,
                'color' => '#D8D8D8'
            ]

        ];

        $path = storage_path('goods/poster/');
        !file_exists($path) && mkdir($path, 0777, TRUE);

        $md5  = md5(json_encode($parameter));
        $file = $md5 . ".png";
        if ( !is_file($path . $file)) {
            set_time_limit(0);
            @ini_set("memory_limit", "256M");

            $target = imagecreatetruecolor(690, 990);
            $color  = imagecolorAllocate($target, 0, 0, 0);
            imagefill($target, 0, 0, $color);
            imagecopy($target, $target, 0, 0, 0, 0, 690, 990);
            $qrcode = preg_replace("/\\/0\$/i", "/96", $parameter["qrcode"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["qrcode"], $qrcode);
            $target = $this->mergeImage($target, $parameter["avatar"], $parameter["avatar"]["thumb"]);
            $goods  = preg_replace("/\\/0\$/i", "/96", $parameter["goodsImg"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["goodsImg"], $goods);
            $thumb  = preg_replace("/\\/0\$/i", "/96", $parameter["masterImg"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["masterImg"], $thumb);
            $thumb  = preg_replace("/\\/0\$/i", "/96", $parameter["icon"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["icon"], $thumb);
            $target = $this->mergeText($target, $parameter["goodsTitle"], $parameter["goodsTitle"]["text"]);
            $target = $this->mergeText($target, $parameter["nickName"], $parameter["nickName"]["text"]);
            $target = $this->mergeText($target, $parameter["summary"], $parameter["summary"]["text"]);
            $target = $this->mergeText($target, $parameter["summaryTwo"], $parameter["summaryTwo"]["text"]);
            $target = $this->mergeText($target, $parameter["recommend"], $parameter["recommend"]["text"]);
            $target = $this->mergeText($target, $parameter["price"], $parameter["price"]["text"]);
            $target = $this->mergeLine($target, $parameter["separateLine"]);

            if (intval(str_replace("¥", "", $parameter["originPrice"]["text"])) > 0) {
                $target = $this->mergeText($target, $parameter["originPrice"], $parameter["originPrice"]["text"]);
                $target = $this->mergeLine($target, $parameter["line"]);
            }

            imagepng($target, $path . $file);
            imagedestroy($target);

        }

        $localPath = $path . $file;

        $qrCodeUrl = (new BaseService())->uploadImageByGw($localPath);
        if ( !$qrCodeUrl) {
            return ['code' => 62021, 'msg' => '图片上传失败请重试', 'data' => []];
        }

        unlink($localPath);
        unlink($qrCode);

        return ['code' => 200, 'msg' => 'success', 'data' => ['posterUrl' => $qrCodeUrl]];
    }

    public function getDocInvitePosterImage(array $params)
    {
        $qrCode = $this->createQrcodeImg($params, 8);

        $parameter = [
            'masterImg' => [
                'thumb'  => $params['masterImg'],
                'left'   => 0,
                'top'    => 0,
                'width'  => 975,
                'height' => 1293
            ],
            'qrcode'    => [
                'thumb'  => $qrCode,
                'left'   => 363,
                'top'    => 1017,
                'width'  => 251,
                'height' => 251
            ]
        ];

        $path = storage_path('goods/poster/');
        !file_exists($path) && mkdir($path, 0777, TRUE);

        $md5  = md5(json_encode($parameter));
        $file = $md5 . ".png";
        if ( !is_file($path . $file)) {
            set_time_limit(0);
            @ini_set("memory_limit", "256M");

            $target = imagecreatetruecolor(975, 1293);
            $color  = imagecolorAllocate($target, 0, 0, 0);
            imagefill($target, 0, 0, $color);
            imagecopy($target, $target, 0, 0, 0, 0, 690, 990);
            $qrcode = preg_replace("/\\/0\$/i", "/96", $parameter["qrcode"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["qrcode"], $qrcode);
            $thumb  = preg_replace("/\\/0\$/i", "/96", $parameter["masterImg"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["masterImg"], $thumb);
            imagepng($target, $path . $file);
            imagedestroy($target);

        }

        $localPath = $path . $file;
        $qrCodeUrl = (new BaseService())->uploadImageByGw($localPath);
        if ( !$qrCodeUrl) {
            return ['code' => 62021, 'msg' => '图片上传失败请重试', 'data' => []];
        }

        unlink($localPath);
        unlink($qrCode);

        return ['code' => 200, 'msg' => 'success', 'data' => ['posterUrl' => $qrCodeUrl]];
    }

    private function createImage($imgurl)
    {
        ini_set("memory_limit", "-1");

        if (strpos($imgurl, 'http') !== FALSE) {
            $res = httpGet($imgurl, '');

            return imagecreatefromstring($res);
        }

        $imgurl = file_get_contents($imgurl);

        return imagecreatefromstring($imgurl);
    }

    private function mergeImage($target, $data, $imgurl)
    {
        $img = $this->createImage($imgurl);
        $w   = imagesx($img);
        $h   = imagesy($img);
        imagecopyresized($target, $img, $data["left"], $data["top"], 0, 0, $data["width"], $data["height"], $w, $h);
        imagedestroy($img);

        return $target;
    }

    private function mergeText($target, $data, $text, $center = FALSE)
    {
        $font   = base_path('public') . "/PingFang.ttc";
        $colors = $this->hex2rgb($data["color"]);
        $color  = imagecolorallocate($target, $colors["red"], $colors["green"], $colors["blue"]);
        if ($center) {
            $fontBox = imagettfbbox($data["size"], 0, $font, $data["text"]);
            imagettftext($target, $data["size"], 0, ceil(($data["width"] - $fontBox[2]) / 2), $data["top"] + $data["size"], $color, $font, $text);
        } else {
            imagettftext($target, $data["size"], 0, $data["left"], $data["top"] + $data["size"], $color, $font, $text);
        }

        return $target;
    }

    private function mergeLine($target, $data)
    {
        $colors = $this->hex2rgb($data["color"]);
        $color  = imagecolorallocate($target, $colors["red"], $colors["green"], $colors["blue"]);
        ImageLine($target, $data["x1"], $data["y1"], $data["x2"], $data["y2"], $color);

        return $target;
    }

    private function hex2rgb($colour)
    {
        if ($colour[0] == "#") {
            $colour = substr($colour, 1);
        }
        if (strlen($colour) == 6) {
            list($r, $g, $b) = [$colour[0] . $colour[1], $colour[2] . $colour[3], $colour[4] . $colour[5]];
        } else {
            if (strlen($colour) == 3) {
                list($r, $g, $b) = [$colour[0] . $colour[0], $colour[1] . $colour[1], $colour[2] . $colour[2]];
            } else {
                return FALSE;
            }
        }
        $r = hexdec($r);
        $g = hexdec($g);
        $b = hexdec($b);

        return ["red" => $r, "green" => $g, "blue" => $b];
    }

    private function createQrcodeImg(array $params, $size = 4)
    {
        $filePath = storage_path('goods/qr_code/');
        $fileName = md5(json_encode($params)) . '.jpg';

        !file_exists($filePath) && mkdir($filePath, 0777, TRUE);
        $qr_code_file = $filePath . $fileName;

        /* 生成二维码 */
        if ( !file_exists($qr_code_file)) {
            \QRcode::png($params['targetUrl'], $qr_code_file, QR_ECLEVEL_L, $size, 1);
        }

        return $qr_code_file;
    }

}