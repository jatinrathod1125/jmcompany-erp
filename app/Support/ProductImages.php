<?php
namespace App\Support;

/** Real photography (Unsplash CDN) matched to a product by name keyword.
 *  Used to seed demo menus and as a graceful fallback in the UI. */
class ProductImages
{
    private static function u(string $id, int $w = 800): string
    {
        return "https://images.unsplash.com/photo-{$id}?w={$w}&q=80&auto=format&fit=crop";
    }

    public static function for(string $name): string
    {
        $n = strtolower($name);
        // Specific items first, so e.g. "Paneer Roll" matches roll (not paneer)
        // and "Fresh Lime Soda" matches soda (not a generic dessert).
        $map = [
            'kulhad' => '1571934811356-5cc061b6821f', 'hot chocolate' => '1542990253-a781e04c0082',
            'lassi' => '1553530666-ba11a7da3888', 'fries' => '1573080496219-bb080dd4f877',
            'keratin' => '1522337660859-02fbefca4702', 'smoothening' => '1522337660859-02fbefca4702',
            'hair color' => '1562322140-8baeececf3df', 'hair spa' => '1522337660859-02fbefca4702',
            'manicure' => '1604654894610-df63bc536371', 'pedicure' => '1519014816548-bf5fe059798b',
            'bridal' => '1487412947147-5cebf100ffc2', 'makeup' => '1487412947147-5cebf100ffc2',
            'massage' => '1600334129128-685c5582fd35', 'de-tan' => '1570172619644-dfd03ed5d881',
            'threading' => '1512290923902-8a9f81dc236c', 'waxing' => '1519415943484-9fa1873496d4',
            'kids' => '1503951914875-452162b0f3f1',
            'puff' => '1601050690597-df0568f70950', 'samosa' => '1601050690597-df0568f70950',
            'roll' => '1626700051175-6818013e1d4f', 'wrap' => '1626700051175-6818013e1d4f',
            'lime soda' => '1551538827-9c037cb4f32a', 'mojito' => '1551538827-9c037cb4f32a',
            'lemonade' => '1523677011781-c91d1bbe2f9e', 'soda' => '1551538827-9c037cb4f32a',
            'lime' => '1551538827-9c037cb4f32a',
            'truffle' => '1578985545062-69928b1d9587', 'black forest' => '1606313564200-e75d5e30476c',
            'red velvet' => '1565958011703-44f9829ba187', 'pineapple' => '1488477181946-6428a0291777',
            'cake' => '1578985545062-69928b1d9587', 'pastry' => '1486427944299-d1955d23e34d',
            'croissant' => '1555507036-ab1f4038808a',
            'brownie' => '1606313564200-e75d5e30476c',
            'cold coffee' => '1461023058943-07fcbe16d735', 'coffee' => '1509042239860-f550ce710b93',
            'cappuccino' => '1509042239860-f550ce710b93', 'espresso' => '1509042239860-f550ce710b93',
            'chai' => '1571934811356-5cc061b6821f', 'tea' => '1571934811356-5cc061b6821f',
            'sandwich' => '1528735602780-2552fd46c7af', 'maggi' => '1585032226651-759b368d7246',
            'paneer' => '1631452180519-c014fe946bc7', 'dal' => '1546833999-b9f581a1996d',
            'biryani' => '1563379091339-03b21ab4a4f8', 'naan' => '1565557623262-b51c2513a641',
            'roti' => '1565557623262-b51c2513a641', 'gulab' => '1666190092159-3171cf0fbb12',
            'hair' => '1560066984-138dadb4c035', 'beard' => '1503951914875-452162b0f3f1',
            'facial' => '1570172619644-dfd03ed5d881', 'clean' => '1570172619644-dfd03ed5d881',
            'salt' => '1542838132-92c53300491e', 'sugar' => '1542838132-92c53300491e',
            'flour' => '1509440159596-0249088772ff', 'milk' => '1550583724-b2692b85b150',
            'biscuit' => '1499636136210-6f4ee915583e', 'paracetamol' => '1587854692152-cbe660dbde88',
            'syrup' => '1471864190281-a93a3070b6de', 'vitamin' => '1471864190281-a93a3070b6de',
            'sanitizer' => '1587854692152-cbe660dbde88', 'burger' => '1568901346375-23c9450c58cd',
            'pizza' => '1513104890138-7c749659a591', 'salad' => '1512621776951-a57141f2eefd',
            'ice cream' => '1563805042-7684c019e1cb', 'dessert' => '1551024506-0bccd828d307',
        ];
        foreach ($map as $key => $id) {
            if (str_contains($n, $key)) return self::u($id);
        }
        return self::u('1504674900247-0877df9cc836');
    }

    public static function cover(string $type): string
    {
        return self::u(match ($type) {
            'bakery' => '1509440159596-0249088772ff',
            'cafe' => '1554118811-1e0d58224f24',
            'restaurant' => '1517248135467-4c7edcad34c4',
            'salon' => '1560066984-138dadb4c035',
            'kirana' => '1542838132-92c53300491e',
            'pharmacy' => '1587854692152-cbe660dbde88',
            default => '1554118811-1e0d58224f24',
        }, 1600);
    }
}
