@include('errors.layout', [
    'code' => '500',
    'title' => 'Kesalahan server',
    'shortHeading' => 'Server bermasalah.',
    'heading' => 'Ada yang rusak di sisi server. Coba lagi sebentar lagi.',
    'message' => 'Wabul sedang memeriksa kabel server. Muat ulang halaman dalam beberapa saat.',
])
