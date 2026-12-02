<?php

namespace App\Http\Helpers;

use App\Models\Customer;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AppHelper
{
    // Existing constants and methods...

    const USER_SUPER_ADMIN = 1;
    const USER_ADMINISTRATOR = 2;
    const USER_ADMIN = 3;
    const USER_DIRECTOR = 4;
    const USER_MANAGER = 5;
    const USER_RSM = 6;
    const USER_ASM = 7;
    const USER_SUP = 8;
    const USER_EMPLOYEE = 9;
    const USER_SE = 10;
    const USER_SM = 11;

    const USER = [
        self::USER_SUPER_ADMIN => 'Super Administrator',
        self::USER_ADMINISTRATOR => 'Administrator',
        self::USER_ADMIN => 'Admin',
        self::USER_DIRECTOR => 'Director',
        self::USER_MANAGER => 'Manager',
        self::USER_SE => 'SE',
        self::USER_SUP => 'Supervisor',
        self::USER_ASM => 'ASM',
        self::USER_RSM => 'RSM',
        self::USER_SM => 'SM',
        self::USER_EMPLOYEE => 'Sale Support',
    ];

    const ALL = 1;
    const SALE = 2;
    const SE = 3;
    const HRC = 4;
    const USER_TYPE = [
        self::ALL => 'All',
        self::SALE => 'SSP',
        self::SE => 'SE',
        self::HRC => 'HRC',
    ];

    const UMBRELLA = 1;
    const TUMBLER = 2;
    const PARASOL = 3;
    const JACKET = 4;
    const BOTTLE_HOLDER = 5;
    const ICE_BOX_200L = 6;
    const CAP_BLUE = 7;
    const HAT = 8;
    const GLASS_CUP = 9;
    const ICE_BOX_27L = 10;
    const ICE_BOX_45L = 11;
    const T_SHIRT_RUNNING = 12;
    const LUNCH_BOX = 13;
    const LSK_FAN_16_DSF_9163 = 14;
    const PAPER_CUP_250ML = 15;
    const TISSUE_BOX = 16;

    const MATERIAL = [
        self::UMBRELLA => 'Umbrella',
        self::TUMBLER => 'Tumbler',
        self::PARASOL => 'Parasol',
        self::JACKET => 'Jacket',
        self::BOTTLE_HOLDER => 'Bottle holder',
        self::ICE_BOX_200L => 'Ice box 200L',
        self::CAP_BLUE => 'Cap Blue',
        self::HAT => 'Hat',
        self::GLASS_CUP => 'Glass cup',
        self::ICE_BOX_27L => 'Ice Box 27L',
        self::ICE_BOX_45L => 'Ice Box 45L',
        self::T_SHIRT_RUNNING => 'T-Shirt (Running)',
        self::LUNCH_BOX => 'Lunch Box',
        self::LSK_FAN_16_DSF_9163 => 'LSK Fan 16" DSF-9163',
        self::PAPER_CUP_250ML => 'Paper Cup (250ml)',
        self::TISSUE_BOX => 'Tissue Box',
    ];

    const GENDER = [
        1 => 'Male',
        2 => 'Female'
    ];

    const រទះរុញ = 1;
    const រុឺម៉ក = 2;
    const លក់រាយ = 3;
    const ធុងទឹកកក = 4;
    const អ្នកប្រើប្រាស់ចុងក្រោយ​ = 5;
    const CUSTOMER_TYPE = [
        1 => 'រទះរុញ',
        2 => 'រុឺម៉ក',
        3 => 'លក់រាយ',
        4 => 'ធុងទឹកកក',
        5 => 'អ្នកប្រើប្រាស់ចុងក្រោយ',
    ];


    const GENDER_MALE = 1;
    const GENDER_FEMALE = 2;
    const LANGUAGES = ['en', 'kh'];

    // const AREAS = [
    //     'Ussa (R1-01)' => [
    //         1 => 'S-04',
    //         2 => 'S-111',
    //         3 => 'S-75',
    //         4 => 'S-90',
    //         5 => 'S-94',
    //     ],
    //     'S_Panha (R1-02)' => [
    //         6 => 'S-100',
    //         7 => 'S-112',
    //         8 => 'S-45',
    //         9 => 'S-77',
    //         10 => 'S-97',
    //     ],
    //     'S-VA (R2-01)' => [
    //         11 => 'S-113',
    //         12 => 'S-30',
    //         13 => 'S-86',
    //         14 => 'S-98',
    //         15 => 'S-99',
    //     ],
    //     'Doeun (R2-02)' => [
    //         16 => 'S-110',
    //         17 => 'S-76',
    //         18 => 'S-81',
    //         19 => 'S-91',
    //         20 => 'S-96',
    //     ],
    // ];

    const AREAS = [
        'Ussa (R1-01)' => [
            1 => 'S-04',
            2 => 'S-75',
            3 => 'S-90',
            4 => 'S-111',
        ],
        'S_Sovanpanha (R1-02)' => [
            5 => 'S-45',
            6 => 'S-97',
            7 => 'S-112',
        ],
        'L_Bundara (R1-03)' => [
            8 => 'S-77',
            9 => 'S-94',
            10 => 'S-100',
        ],
        'S_VA (R2-01)' => [
            11 => 'S-30',
            12 => 'S-86',
            13 => 'S-98',
            14 => 'S-99',
        ],
        'H_Doeun (R2-02)' => [
            15 => 'S-81',
            16 => 'S-91',
            17 => 'S-110',
            22 => 'S-115',
            18 => 'S-76',
        ],
        'Y_Sophat (R2-03)' => [
            19 => 'S-96',
            20 => 'S-113',
            21 => 'S-114',
        ],
    ];

    // / Customer type for sale promotion

        const អាហារដ្ឋាន = 1;
        const រមណីយដ្ឋាន = 2;
        const សាលារៀន = 3;
        const មន្ទីរពេទ្យ = 4;
        const តារាបាល់ = 5;
        const ក្លឺបហាត់ប្រាណ = 6;
        const កាស៊ីណូ = 7;
        const សណ្ឋាគារ = 8;
        const ការ៉ាសសាំង = 9;
        const កន្លែងកំសាន្ត = 10;
        const ម៉ាត់ឬផ្សារទំនើប = 11;
        const ហាងកាហ្វេ = 12;
        const ក្រុមហ៊ុនដៃគូសហការ = 13;
        const លក់តាមរទេះ = 14;


        const CUSTOMER_TYPE_PROVINCE = [
            1 => 'អាហារដ្ឋាន',
            2 => 'រមណីយដ្ឋាន',
            3 => 'សាលារៀន',
            4 => 'មន្ទីរពេទ្យ',
            5 => 'តារាងបាល់',
            6 => 'ក្លឺបហាត់ប្រាណ',
            7 => 'កាស៊ីណូ',
            8 => 'សណ្ឋាគារ',
            9 => 'ការ៉ាសសាំង',
            10 => 'កន្លែងកំសាន្ត',
            11 => 'ម៉ាត់ឬផ្សារទំនើប',
            12 => 'ហាងកាហ្វេ',
            13 => 'ក្រុមហ៊ុនដៃគូសហការ',
            14 => 'លក់តាមរទេះ',
        ];

        const CUSTOMER_TYPE_HRC = [
            1 => 'Short Stay',
            2 => 'Restaurant',
            3 => 'Sport',
            4 => 'Company',
        ];

    public static function getAreaMap() 
    {
        static $map = null;

        if ($map !== null) {
            return $map;
        }

        $map = [];

        foreach (self::AREAS as $area => $rooms) {

            foreach ($rooms as $id => $name) {
                $map[$id] = $name;
            }

        }

        return $map;
    }
    public static function getAreaNameById($areaId)
    {
        if (empty($areaId)) {
            return null;
        }

        $map = self::getAreaMap();

        return $map[$areaId] ?? $areaId;
    }
//search area by text and return area ids
public static function getAreaIdsBySearch($search)
{
    $areaIds = [];

    foreach (self::AREAS as $manager => $areas) {
        foreach ($areas as $id => $code) {
            if (stripos($code, $search) !== false || stripos($manager, $search) !== false) {
                $areaIds[] = $id;
            }
        }
    }

    return $areaIds;
}

     public static function getAreas()
    {
        return self::AREAS;
    }
public static function getAreaIdByText($areaText)
{
    foreach (self::AREAS as $areaGroup => $areas) {
        foreach ($areas as $id => $area) {
            if ($area === $areaText) {
                return $id;
            }
        }
    }
    return null;
}

public static function getAreaGroupIds($areaId)
{
    foreach (self::AREAS as $group => $areas) {
        if (array_key_exists($areaId, $areas)) {
            return array_keys($areas); // return [1,2,3,4]
        }
    }
    return [$areaId]; // fallback
}

public static function getAreaValue($areaKey)
    {
        foreach (self::AREAS as $group) {
            if (isset($group[$areaKey])) {
                return $group[$areaKey];
            }
        }
        return null;
    }


    /**
     * Resolve area_id to a display name (e.g., 'S-04' to 'Ussa (R1-01): S-04').
     *
     * @param string $area_id
     * @return string
     */
    public static function getAreaName($area_id)
    {
        foreach (self::AREAS as $group => $areas) {
            if (isset($areas[$area_id])) {
                return "$group: {$areas[$area_id]}";
            }
        }
        return $area_id ?: '-';
    }
    public static function normalizeIds($ids)
{
    if (empty($ids)) {
        return [];
    }
    
    // If it's a JSON string array
    if (is_string($ids) && strpos($ids, '[') === 0) {
        $decoded = json_decode($ids, true);
        return is_array($decoded) ? $decoded : [];
    }
    
    // If it's a single ID
    if (is_numeric($ids)) {
        return [$ids];
    }
    
    // If it's already an array
    if (is_array($ids)) {
        return $ids;
    }
    
    return [];
}


public static function shortEncrypt($string)
{
    if (empty($string)) {
        return null;
    }

    $key = substr(
        hash('sha256', config('app.key')),
        0,
        32
    );

    $iv = random_bytes(16);

    $encrypted = openssl_encrypt(
        $string,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    if ($encrypted === false) {
        return null;
    }

    $result = base64_encode($iv . $encrypted);

    return rtrim(
        strtr($result, '+/', '-_'),
        '='
    );
}

// resize image function
// AppHelper.php
public static function resizeAndCompressImage($file)
{
    // Create image from uploaded file
    $image = null;
    $mimeType = $file->getMimeType();
    
    switch ($mimeType) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($file->path());
            break;
        case 'image/png':
            $image = imagecreatefrompng($file->path());
            break;
        case 'image/webp':
            $image = imagecreatefromwebp($file->path());
            break;
        case 'image/gif':
            $image = imagecreatefromgif($file->path());
            break;
        default:
            throw new Exception('Unsupported image format');
    }
    
    return self::processImageResize($image, $mimeType);
}

public static function resizeAndCompressBase64Image($base64String)
{
    // Decode base64 string
    $image = str_replace('data:image/png;base64,', '', $base64String);
    $image = str_replace(' ', '+', $image);
    $imageData = base64_decode($image);
    
    // Create image from string
    $imageResource = imagecreatefromstring($imageData);
    
    if ($imageResource === false) {
        throw new Exception('Failed to create image from base64 string');
    }
    
    // Process the image
    $result = self::processImageResize($imageResource, 'image/jpeg');
    
    // Free memory
    imagedestroy($imageResource);
    
    return $result;
}

private static function processImageResize($image, $mimeType = 'image/jpeg')
{
    // Get original dimensions
    $originalWidth = imagesx($image);
    $originalHeight = imagesy($image);
    
    // Define maximum dimensions (you can adjust these values)
    $maxWidth = 1200;
    $maxHeight = 1200;
    
    // Calculate new dimensions maintaining aspect ratio
    if ($originalWidth > $maxWidth || $originalHeight > $maxHeight) {
        $ratio = $originalWidth / $originalHeight;
        
        if ($maxWidth / $maxHeight > $ratio) {
            $newWidth = $maxHeight * $ratio;
            $newHeight = $maxHeight;
        } else {
            $newWidth = $maxWidth;
            $newHeight = $maxWidth / $ratio;
        }
        
        // Create new image with calculated dimensions
        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG and GIF
        if ($mimeType == 'image/png' || $mimeType == 'image/gif') {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
            imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
        }
        
        // Resize the image
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
        
        // Free original image memory
        imagedestroy($image);
        $image = $newImage;
    }
    
    // Capture the compressed image
    ob_start();
    
    // Adjust quality based on mime type
    switch ($mimeType) {
        case 'image/jpeg':
            imagejpeg($image, null, 75); // 75% quality for JPEG
            break;
        case 'image/png':
            imagepng($image, null, 7); // Compression level 7 (0-9) for PNG
            break;
        case 'image/webp':
            imagewebp($image, null, 80); // 80% quality for WebP
            break;
        case 'image/gif':
            imagegif($image);
            break;
        default:
            // Default to JPEG if unsupported
            imagejpeg($image, null, 75);
            break;
    }
    
    $compressedImage = ob_get_clean();
    
    // Free memory
    imagedestroy($image);
    
    return $compressedImage;
}

// Optional: Helper method to get image size in KB
public static function getImageSizeInKB($imageContent)
{
    return strlen($imageContent) / 1024;
}

// Optional: Method to resize to specific dimensions
public static function resizeToSpecificSize($file, $maxWidth = 800, $maxHeight = 800, $quality = 75)
{
    $image = null;
    $mimeType = $file->getMimeType();
    
    switch ($mimeType) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($file->path());
            break;
        case 'image/png':
            $image = imagecreatefrompng($file->path());
            break;
        case 'image/webp':
            $image = imagecreatefromwebp($file->path());
            break;
        case 'image/gif':
            $image = imagecreatefromgif($file->path());
            break;
        default:
            throw new Exception('Unsupported image format');
    }
    
    return self::processResizeWithCustomSettings($image, $mimeType, $maxWidth, $maxHeight, $quality);
}

private static function processResizeWithCustomSettings($image, $mimeType, $maxWidth, $maxHeight, $quality)
{
    // Get original dimensions
    $originalWidth = imagesx($image);
    $originalHeight = imagesy($image);
    
    // Calculate new dimensions maintaining aspect ratio
    if ($originalWidth > $maxWidth || $originalHeight > $maxHeight) {
        $ratio = $originalWidth / $originalHeight;
        
        if ($maxWidth / $maxHeight > $ratio) {
            $newWidth = $maxHeight * $ratio;
            $newHeight = $maxHeight;
        } else {
            $newWidth = $maxWidth;
            $newHeight = $maxWidth / $ratio;
        }
        
        // Create new image
        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency
        if ($mimeType == 'image/png' || $mimeType == 'image/gif') {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
            imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
        }
        
        // Resize
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
        imagedestroy($image);
        $image = $newImage;
    }
    
    // Capture output
    ob_start();
    
    switch ($mimeType) {
        case 'image/jpeg':
            imagejpeg($image, null, $quality);
            break;
        case 'image/png':
            // Convert PNG quality (0-9) from percentage
            $pngQuality = 9 - round(($quality / 100) * 9);
            imagepng($image, null, $pngQuality);
            break;
        case 'image/webp':
            imagewebp($image, null, $quality);
            break;
        case 'image/gif':
            imagegif($image);
            break;
        default:
            imagejpeg($image, null, $quality);
            break;
    }
    
    $result = ob_get_clean();
    imagedestroy($image);
    
    return $result;
}

    public static function getUserUnderManagement($user = null): Builder
    {
        $user = $user ?? Auth::user();

        if (!$user) {
            return User::query()->whereRaw('1 = 0');
        }

        $query = User::with(['role', 'manager', 'supervisor']);

        $userId = $user->id;
        $roleId = (int) $user->role_id;
        $type   = (int) $user->type;

        /*
        |--------------------------------------------------------------------------
        | SE Users
        |--------------------------------------------------------------------------
        */
        if (
            $type === self::SE &&
            in_array($roleId, [
                self::USER_MANAGER,
                self::USER_RSM,
                self::USER_ASM,
                self::USER_SUP,
                self::USER_EMPLOYEE,
            ], true)
        ) {
            if ($roleId === self::USER_MANAGER) {

                $query->where(function ($q) use ($userId) {
                    $q->where(function ($subQuery) {
                        $subQuery->whereIn('role_id', [
                            self::USER_RSM,
                            self::USER_ASM,
                            self::USER_SUP,
                            self::USER_EMPLOYEE,
                        ])->where('type', self::SE);
                    })->orWhere('id', $userId);
                });

            } elseif ($roleId === self::USER_RSM) {

                $query->where(function ($q) use ($userId) {
                    $q->where(function ($subQuery) use ($userId) {
                        $subQuery->whereIn('role_id', [
                            self::USER_ASM,
                            self::USER_SUP,
                            self::USER_EMPLOYEE,
                        ])
                        ->where('type', self::SE)
                        ->where('rsm_id', $userId);
                    })->orWhere('id', $userId);
                });

            } elseif ($roleId === self::USER_ASM) {

                $query->where(function ($q) use ($userId) {
                    $q->where(function ($subQuery) use ($userId) {
                        $subQuery->whereIn('role_id', [
                            self::USER_SUP,
                            self::USER_EMPLOYEE,
                        ])
                        ->where('type', self::SE)
                        ->where('asm_id', $userId);
                    })->orWhere('id', $userId);
                });

            } elseif ($roleId === self::USER_SUP) {

                $query->where(function ($q) use ($userId) {
                    $q->where(function ($subQuery) use ($userId) {
                        $subQuery->where('role_id', self::USER_EMPLOYEE)
                            ->where('type', self::SE)
                            ->where('sup_id', $userId);
                    })->orWhere('id', $userId);
                });

            } elseif ($roleId === self::USER_EMPLOYEE) {

                $query->where('id', $userId);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SALE Users
        |--------------------------------------------------------------------------
        */
        elseif (
            $type === self::SALE &&
            in_array($roleId, [
                self::USER_MANAGER,
                self::USER_RSM,
                self::USER_ASM,
                self::USER_SUP,
                self::USER_EMPLOYEE,
            ], true)
        ) {
            if ($roleId === self::USER_MANAGER) {

                $query->where(function ($q) use ($userId, $user) {

                    $q->where(function ($subQuery) {
                        $subQuery->whereIn('role_id', [
                            self::USER_RSM,
                            self::USER_ASM,
                            self::USER_SUP,
                            self::USER_EMPLOYEE,
                        ])
                        ->where('type', self::SALE)
                        ->where('status', 1);
                    });

                    // NSM can also see active HRC users
                    if ($user->position === 'NSM') {
                        $q->orWhere(function ($subQuery) {
                            $subQuery->where('type', self::HRC)
                                ->where('status', 1);
                        });
                    }

                    // Always include logged-in user
                    $q->orWhere('id', $userId);
                });

            } elseif ($roleId === self::USER_RSM) {

                $query->where(function ($q) use ($userId) {
                    $q->where(function ($subQuery) use ($userId) {
                        $subQuery->whereIn('role_id', [
                            self::USER_ASM,
                            self::USER_SUP,
                            self::USER_EMPLOYEE,
                        ])
                        ->where('type', self::SALE)
                        ->where('rsm_id', $userId)
                        ->where('status', 1);
                    })->orWhere('id', $userId);
                });

            } elseif ($roleId === self::USER_ASM) {

                $query->where(function ($q) use ($userId) {
                    $q->where(function ($subQuery) use ($userId) {
                        $subQuery->whereIn('role_id', [
                            self::USER_SUP,
                            self::USER_EMPLOYEE,
                        ])
                        ->where('type', self::SALE)
                        ->where('asm_id', $userId)
                        ->where('status', 1);
                    })->orWhere('id', $userId);
                });

            } elseif ($roleId === self::USER_SUP) {

                $query->where(function ($q) use ($userId) {
                    $q->where(function ($subQuery) use ($userId) {
                        $subQuery->where('role_id', self::USER_EMPLOYEE)
                            ->where('type', self::SALE)
                            ->where('sup_id', $userId)
                            ->where('status', 1);
                    })->orWhere('id', $userId);
                });

            } elseif ($roleId === self::USER_EMPLOYEE) {

                $query->where('id', $userId);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Other User Types / Roles
        |--------------------------------------------------------------------------
        */
        elseif ($roleId === self::USER_MANAGER) {

            $query->where(function ($q) use ($userId) {
                $q->where('id', $userId)
                    ->orWhere('manager_id', $userId);
            });

        } elseif ($roleId === self::USER_ADMINISTRATOR) {

            $query->where(function ($q) use ($userId) {
                $q->whereNotIn('role_id', [
                    self::USER_SUPER_ADMIN,
                ])->orWhere('id', $userId);
            });

        } elseif ($roleId === self::USER_ADMIN) {

            $query->where(function ($q) use ($userId) {
                $q->whereNotIn('role_id', [
                    self::USER_SUPER_ADMIN,
                    self::USER_ADMINISTRATOR,
                ])->orWhere('id', $userId);
            });

        } elseif ($roleId === self::USER_DIRECTOR) {

            $query->where(function ($q) use ($userId) {
                $q->whereNotIn('role_id', [
                    self::USER_SUPER_ADMIN,
                    self::USER_ADMINISTRATOR,
                    self::USER_ADMIN,
                ])->orWhere('id', $userId);
            });

        } elseif (!in_array($roleId, [
            self::USER_SUPER_ADMIN,
            self::USER_ADMIN,
        ], true)) {

            $query->where('id', $userId);
        }

        return $query;
    }

public static function getCustomerQueryUnderManagement(
        Request $request,
        User $user
    )
    {
        $query = Customer::with(['user', 'depo']);

        $roleId   = $user->role_id;
        $userId   = $user->id;
        $userType = $user->type;

        $rawAreaText = $user->area;
        $loggedUserAreaId = AppHelper::getAreaIdByText($rawAreaText);

        // ============================================================
        // SALE + EMPLOYEE
        // Show only customers created by the logged-in employee
        // ============================================================
        if (
            $userType == AppHelper::SALE &&
            $roleId == AppHelper::USER_EMPLOYEE
        ) {
            $query->where('user_id', $userId);

            return $query;
        }

        // ============================================================
        // AREA FILTER
        // ============================================================
        $allowedAreaIds = [];

        if ($rawAreaText) {
            // Remove role prefix: ASM-R1-01 -> R1-01
            // RSM-R1 -> R1, SUP-S-04 -> S-04
            $normalized = preg_replace(
                '/^[A-Za-z]+-/',
                '',
                $rawAreaText
            );

            $areas = AppHelper::getAreas();

            // Case 1: Specific S-XX area
            if (preg_match('/^S-\d+$/', $normalized)) {
                foreach ($areas as $group => $subs) {
                    foreach ($subs as $id => $sText) {
                        if ($sText === $normalized) {
                            $allowedAreaIds[] = $id;
                            break 2;
                        }
                    }
                }
            }

            // Case 2: Specific subregion, e.g. R1-01
            elseif (preg_match('/^R\d+-\d{2}$/', $normalized)) {
                foreach ($areas as $group => $subs) {
                    if (strpos($group, "($normalized)") !== false) {
                        foreach ($subs as $id => $sText) {
                            $allowedAreaIds[] = $id;
                        }
                    }
                }
            }

            // Case 3: RSM region, e.g. R1
            elseif (preg_match('/^R\d+$/', $normalized)) {
                foreach ($areas as $group => $subs) {
                    if (strpos($group, "($normalized-") !== false) {
                        foreach ($subs as $id => $sText) {
                            $allowedAreaIds[] = $id;
                        }
                    }
                }
            }

            // Case 4: Numeric area ID
            elseif (is_numeric($loggedUserAreaId)) {
                $allowedAreaIds[] = $loggedUserAreaId;
            }
        }

        $allowedAreaIds = array_values(
            array_unique($allowedAreaIds)
        );

        // ============================================================
        // ADMIN ROLES
        // ============================================================
        $adminRoles = [
            AppHelper::USER_SUPER_ADMIN,
            AppHelper::USER_ADMINISTRATOR,
            AppHelper::USER_ADMIN,
            AppHelper::USER_DIRECTOR,
            AppHelper::USER_MANAGER,
        ];

        // ============================================================
        // NON-ADMIN + NON-ALL USERS
        // Apply hierarchy and area restrictions
        // ============================================================
        if (
            $userType != AppHelper::ALL &&
            !in_array($roleId, $adminRoles)
        ) {
            $query->where(function ($q) use ($user, $userId) {

                // 1. Customers created by the logged-in user
                $q->where('user_id', $userId)

                    // 2. Customers created by users under their hierarchy
                    ->orWhereHas('user', function ($u) use ($userId) {

                        // Manager and RSM
                        $u->where('manager_id', $userId)
                        ->orWhere('rsm_id', $userId)

                        // ASM
                        ->orWhere(function ($jsonQuery) use ($userId) {
                            $jsonQuery
                                ->whereJsonContains(
                                    'asm_id',
                                    (string) $userId
                                )
                                ->orWhere('asm_id', $userId);
                        })

                        // SUP
                        ->orWhere(function ($jsonQuery) use ($userId) {
                            $jsonQuery
                                ->whereJsonContains(
                                    'sup_id',
                                    (string) $userId
                                )
                                ->orWhere('sup_id', $userId);
                        });
                    });

                // 3. Customers created by the user's managers
                $managerIds = AppHelper::normalizeIds($user->manager_id);
                $rsmIds     = AppHelper::normalizeIds($user->rsm_id);
                $asmIds     = AppHelper::normalizeIds($user->asm_id);
                $supIds     = AppHelper::normalizeIds($user->sup_id);

                if (!empty($managerIds)) {
                    $q->orWhereIn('user_id', $managerIds);
                }

                if (!empty($rsmIds)) {
                    $q->orWhereIn('user_id', $rsmIds);
                }

                if (!empty($asmIds)) {
                    $q->orWhereIn('user_id', $asmIds);
                }

                if (!empty($supIds)) {
                    $q->orWhereIn('user_id', $supIds);
                }
            });

            // Apply area restriction
            if (!empty($allowedAreaIds)) {
                $query->whereIn('area_id', $allowedAreaIds);
            } elseif ($rawAreaText) {
                // Preserve existing behavior for unrecognized areas
                $query->where('id', 0);
            }
        }

        return $query;
    }
}
