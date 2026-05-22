<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttr;
use App\Modules\Catalog\Models\ProductImage;
use Cocur\Slugify\Slugify;
use Database\Seeders\Helpers\SeedImageGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ProductSeeder — около 50 реалистичных товаров сантехники по всем
 * категориям из требования 3.1/3.2. Идемпотентен: использует updateOrInsert
 * по уникальному `slug`, привязывает категории/подкатегории, генерирует
 * локальные плейсхолдеры в storage/app/public/seed/products.
 */
final class ProductSeeder extends Seeder
{
    /**
     * Маппинг человекочитаемого ключа на slug категории
     * (как реально засеяно CategorySeeder через cocur/slugify).
     */
    private const CATEGORY_SLUG_MAP = [
        'смесители'        => 'smesiteli',
        'раковины'         => 'rakoviny',
        'унитазы'          => 'unitazy',
        'душевые-sistemy'  => 'dushevye-sistemy',
        'душевые-системы'  => 'dushevye-sistemy',
        'ванны'            => 'vanny',
        'сифоны'           => 'sifony',
        'подводки'         => 'podvodki',
        'аксессуары'       => 'aksessuary',
        'для-кухни'        => 'dlya-kuhni',
        'для-ванны'        => 'dlya-vanny',
        'для-душа'         => 'dlya-dusha',
    ];

    /** Список наполнения категорий: [имя_категории, имя_родителя_или_null]. */
    public function run(): void
    {
        $slugify = new Slugify();
        $slugify->activateRuleSet('russian');

        $generator = new SeedImageGenerator();
        $imageDir = storage_path('app/public/seed/products');

        $catalog = $this->resolveCategories();
        $items = $this->buildItemDefinitions();

        $seed = 0;
        foreach ($items as $item) {
            $seed++;
            [$catKey, $subKey] = $item['category_path'];
            // Маппинг локальных «человеческих» ключей на slug-таблицу.
            $catSlug = self::CATEGORY_SLUG_MAP[$catKey] ?? null;
            $subSlug = $subKey !== null ? (self::CATEGORY_SLUG_MAP[$subKey] ?? null) : null;
            $categoryId = $catSlug !== null ? ($catalog[$catSlug] ?? null) : null;
            $subId = $subSlug !== null ? ($catalog[$subSlug] ?? null) : null;
            if ($categoryId === null) {
                continue; // Защита: не должно случаться, если категории засеяны.
            }

            $now = Carbon::now();
            $publishedAt = $now->copy()->subDays($seed % 25);
            $slug = $slugify->slugify($item['name']).'-'.Str::lower(Str::random(4));
            $sku = $this->makeSku($item['brand'], $seed);

            $productData = [
                'sku'            => $sku,
                'name'           => $item['name'],
                'brand'          => $item['brand'],
                'slug'           => $slug,
                'description'    => $this->expandDescription($item['name'], $item['brand'], $item['description']),
                'price'          => $item['price'],
                'stock'          => $item['stock'],
                'category_id'    => $categoryId,
                'subcategory_id' => $subId,
                'material'       => $item['material'],
                'color'          => $item['color'],
                'install_type'   => $item['install_type'],
                'availability'   => $item['stock'] > 0 ? 'in_stock' : 'on_order',
                'is_published'   => true,
                'published_at'   => $publishedAt,
            ];

            $product = Product::query()->updateOrCreate(
                ['sku' => $sku],
                $productData,
            );

            $this->seedAttrs($product, $item);
            $this->seedImages($product, $generator, $imageDir, $catSlug, $seed);
        }
    }

    /**
     * @return array<string, int>  slug => id
     */
    private function resolveCategories(): array
    {
        $rows = DB::table('categories')->select('id', 'slug')->get();
        $map = [];
        foreach ($rows as $row) {
            $map[$row->slug] = (int) $row->id;
        }
        return $map;
    }

    /**
     * Список товаров: ~50 единиц с распределением по категориям.
     *
     * @return list<array{name:string,brand:string,description:string,
     *                    category_path:array{string,?string},
     *                    price:int,stock:int,material:string,color:string,
     *                    install_type:string,warranty_months:int,size:string}>
     */
    private function buildItemDefinitions(): array
    {
        return array_merge(
            // Смесители для кухни (6)
            $this->faucetsKitchen(),
            // Смесители для ванны (6)
            $this->faucetsBath(),
            // Смесители для душа (4)
            $this->faucetsShower(),
            // Раковины (6)
            $this->sinks(),
            // Унитазы (6)
            $this->toilets(),
            // Душевые системы (6)
            $this->showerSystems(),
            // Ванны (5)
            $this->bathtubs(),
            // Сифоны (4)
            $this->siphons(),
            // Подводки (3)
            $this->hoses(),
            // Аксессуары (4)
            $this->accessories(),
        );
    }

    /** @return array<int, array<string, mixed>> */
    private function faucetsKitchen(): array
    {
        return [
            [
                'name' => 'Смеситель для кухни Grohe Eurosmart с поворотным изливом',
                'brand' => 'Grohe', 'price' => 12990, 'stock' => 18,
                'description' => 'Однорычажный смеситель с керамическим картриджем и хромированным покрытием SilkMove.',
                'category_path' => ['смесители', 'для-кухни'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'На столешницу', 'warranty_months' => 60, 'size' => 'высота 320 мм',
            ],
            [
                'name' => 'Смеситель Hansgrohe Logis с высоким изливом 220 мм',
                'brand' => 'Hansgrohe', 'price' => 16450, 'stock' => 12,
                'description' => 'Высокий профиль с поворотом 360°, аэратор EcoSmart экономит до 30% воды.',
                'category_path' => ['смесители', 'для-кухни'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'На столешницу', 'warranty_months' => 60, 'size' => 'высота 350 мм',
            ],
            [
                'name' => 'Смеситель Iddis Kitchen K11 с выдвижной лейкой',
                'brand' => 'Iddis', 'price' => 7890, 'stock' => 24,
                'description' => 'Двухрежимная лейка струя/душ, силиконовый шланг 1.5 м, удобен для мойки крупной посуды.',
                'category_path' => ['смесители', 'для-кухни'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'На столешницу', 'warranty_months' => 36, 'size' => 'высота 330 мм',
            ],
            [
                'name' => 'Смеситель Damixa Origin EVO с подключением фильтра',
                'brand' => 'Damixa', 'price' => 18900, 'stock' => 8,
                'description' => 'Отдельный канал для питьевой воды, корпус из латуни, итальянский картридж.',
                'category_path' => ['смесители', 'для-кухни'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'На столешницу', 'warranty_months' => 60, 'size' => 'высота 360 мм',
            ],
            [
                'name' => 'Смеситель Lemark Comfort LM3074C для кухни',
                'brand' => 'Lemark', 'price' => 6450, 'stock' => 30,
                'description' => 'Бюджетная классика: поворотный излив, регулируемая температура, простой монтаж.',
                'category_path' => ['смесители', 'для-кухни'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'На столешницу', 'warranty_months' => 24, 'size' => 'высота 290 мм',
            ],
            [
                'name' => 'Смеситель AM.PM Like F8007000 с термостатом',
                'brand' => 'AM.PM', 'price' => 22500, 'stock' => 5,
                'description' => 'Точная регулировка температуры, защита от ожога, расход 7 л/мин.',
                'category_path' => ['смесители', 'для-кухни'],
                'material' => 'Латунь', 'color' => 'Чёрный матовый', 'install_type' => 'На столешницу', 'warranty_months' => 60, 'size' => 'высота 340 мм',
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function faucetsBath(): array
    {
        return [
            ['name' => 'Смеситель для ванны Grohe Costa S с длинным изливом',
                'brand' => 'Grohe', 'price' => 9990, 'stock' => 15,
                'description' => 'Двухвентильный смеситель с керамическими буксами, подключение душа G1/2.',
                'category_path' => ['смесители', 'для-ванны'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 60, 'size' => 'излив 280 мм'],
            ['name' => 'Смеситель Hansgrohe Talis E с лейкой Croma 100',
                'brand' => 'Hansgrohe', 'price' => 24500, 'stock' => 7,
                'description' => 'Однорычажный смеситель с переключателем ванна/душ, в комплекте лейка и стойка 1.6 м.',
                'category_path' => ['смесители', 'для-ванны'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 60, 'size' => 'излив 220 мм'],
            ['name' => 'Смеситель Vidima Quadro для ванны и душа',
                'brand' => 'Vidima', 'price' => 8900, 'stock' => 20,
                'description' => 'Эргономичная ручка, аэратор Neoperl, защита от накипи Easy Clean.',
                'category_path' => ['смесители', 'для-ванны'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 36, 'size' => 'излив 200 мм'],
            ['name' => 'Смеситель Roca Loft с термостатом и душем',
                'brand' => 'Roca', 'price' => 19800, 'stock' => 9,
                'description' => 'Точный термостатический картридж, ограничитель температуры 38°С, безопасный для детей.',
                'category_path' => ['смесители', 'для-ванны'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 60, 'size' => 'излив 175 мм'],
            ['name' => 'Смеситель Iddis Edifice IDB001 для ванны',
                'brand' => 'Iddis', 'price' => 5490, 'stock' => 28,
                'description' => 'Лаконичный дизайн, керамический картридж 35 мм, эксцентрики и накладки в комплекте.',
                'category_path' => ['смесители', 'для-ванны'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 24, 'size' => 'излив 195 мм'],
            ['name' => 'Смеситель AM.PM Bliss с переключателем потока',
                'brand' => 'AM.PM', 'price' => 14500, 'stock' => 13,
                'description' => 'Скрытый автоматический переключатель ванна/душ, материал латунь без свинца.',
                'category_path' => ['смесители', 'для-ванны'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 60, 'size' => 'излив 230 мм'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function faucetsShower(): array
    {
        return [
            ['name' => 'Смеситель для душа Grohe BauEdge однорычажный',
                'brand' => 'Grohe', 'price' => 8990, 'stock' => 22,
                'description' => 'Скрытый монтаж переключателя, рычаг с эргономичным упором.',
                'category_path' => ['смесители', 'для-душа'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 60, 'size' => 'компактный'],
            ['name' => 'Смеситель Hansgrohe Focus E2 для душа',
                'brand' => 'Hansgrohe', 'price' => 12990, 'stock' => 14,
                'description' => 'Технология CoolStart экономит энергию: рычаг по центру = только холодная вода.',
                'category_path' => ['смесители', 'для-душа'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 60, 'size' => 'компактный'],
            ['name' => 'Смеситель Damixa Tradition для душевой',
                'brand' => 'Damixa', 'price' => 6800, 'stock' => 11,
                'description' => 'Классический дизайн в стиле прованс, бронзовое покрытие.',
                'category_path' => ['смесители', 'для-душа'],
                'material' => 'Латунь', 'color' => 'Бронза', 'install_type' => 'Настенный', 'warranty_months' => 36, 'size' => 'компактный'],
            ['name' => 'Смеситель Iddis Element с термостатом',
                'brand' => 'Iddis', 'price' => 11200, 'stock' => 6,
                'description' => 'Защита от ожога, температурный замок, керамический картридж 35 мм.',
                'category_path' => ['смесители', 'для-душа'],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 36, 'size' => 'компактный'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function sinks(): array
    {
        return [
            ['name' => 'Раковина Roca Victoria 60 см подвесная',
                'brand' => 'Roca', 'price' => 5900, 'stock' => 17,
                'description' => 'Классическая овальная форма, отверстие под смеситель, перелив.',
                'category_path' => ['раковины', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Подвесная', 'warranty_months' => 60, 'size' => '600×420×200 мм'],
            ['name' => 'Раковина Vidima Сева 65 см с пьедесталом',
                'brand' => 'Vidima', 'price' => 7500, 'stock' => 13,
                'description' => 'Включает пьедестал-«ножку», скрывает сифон, удобно для классических интерьеров.',
                'category_path' => ['раковины', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'С пьедесталом', 'warranty_months' => 60, 'size' => '650×475×850 мм'],
            ['name' => 'Раковина Cersanit Dorma 80 см для столешницы',
                'brand' => 'Cersanit', 'price' => 9200, 'stock' => 8,
                'description' => 'Накладной монтаж на столешницу, прямоугольная форма, без отверстия под смеситель.',
                'category_path' => ['раковины', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Накладная', 'warranty_months' => 60, 'size' => '800×420×135 мм'],
            ['name' => 'Раковина AM.PM Inspire V2.0 50 см круглая',
                'brand' => 'AM.PM', 'price' => 8400, 'stock' => 9,
                'description' => 'Минималистичная круглая чаша диаметром 50 см, тонкие борта 9 мм.',
                'category_path' => ['раковины', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Накладная', 'warranty_months' => 60, 'size' => 'Ø500×130 мм'],
            ['name' => 'Раковина Iddis Calipso 70 см мебельная',
                'brand' => 'Iddis', 'price' => 6300, 'stock' => 21,
                'description' => 'Модель для тумбы, два отверстия под смеситель, армированная задняя стенка.',
                'category_path' => ['раковины', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Мебельная', 'warranty_months' => 36, 'size' => '700×460×170 мм'],
            ['name' => 'Раковина Roca Inspira 85 см асимметричная',
                'brand' => 'Roca', 'price' => 18900, 'stock' => 4,
                'description' => 'Дизайнерская модель Inspira с асимметричным углом и матовой поверхностью FineCeramic.',
                'category_path' => ['раковины', null],
                'material' => 'Керамика', 'color' => 'Белый матовый', 'install_type' => 'Подвесная', 'warranty_months' => 120, 'size' => '850×500×140 мм'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function toilets(): array
    {
        return [
            ['name' => 'Унитаз Roca Gap напольный с косым выпуском',
                'brand' => 'Roca', 'price' => 13900, 'stock' => 12,
                'description' => 'Compact-форма, антибактериальное покрытие MaxiClean, бачок с двойным сливом.',
                'category_path' => ['унитазы', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Напольный', 'warranty_months' => 60, 'size' => '650×360×400 мм'],
            ['name' => 'Унитаз Cersanit Carina подвесной с инсталляцией',
                'brand' => 'Cersanit', 'price' => 17500, 'stock' => 9,
                'description' => 'В комплекте инсталляция Geberit, кнопка слива, безободковая чаша CleanOn.',
                'category_path' => ['унитазы', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Подвесной', 'warranty_months' => 60, 'size' => '530×360×370 мм'],
            ['name' => 'Унитаз Vidima Сева Дуо моноблок',
                'brand' => 'Vidima', 'price' => 11200, 'stock' => 14,
                'description' => 'Моноблочная конструкция, двухрежимный слив 3/6 л, плавное опускание сиденья.',
                'category_path' => ['унитазы', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Напольный', 'warranty_months' => 60, 'size' => '660×370×780 мм'],
            ['name' => 'Унитаз AM.PM Func приставной безободковый',
                'brand' => 'AM.PM', 'price' => 24500, 'stock' => 5,
                'description' => 'Безободковая модель FlashClean, экономия воды до 30%, тихий слив.',
                'category_path' => ['унитазы', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Приставной', 'warranty_months' => 120, 'size' => '550×360×400 мм'],
            ['name' => 'Унитаз Iddis Calipso компакт',
                'brand' => 'Iddis', 'price' => 8700, 'stock' => 23,
                'description' => 'Бюджетный компакт с микролифтом, выпуск косой, гибкая подводка в комплекте.',
                'category_path' => ['унитазы', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Напольный', 'warranty_months' => 36, 'size' => '630×340×770 мм'],
            ['name' => 'Унитаз Geberit Acanto Rimfree подвесной',
                'brand' => 'Geberit', 'price' => 47900, 'stock' => 3,
                'description' => 'Премиальная безободковая модель Rimfree, керамика TurboFlush, KeraTect-покрытие.',
                'category_path' => ['унитазы', null],
                'material' => 'Керамика', 'color' => 'Белый', 'install_type' => 'Подвесной', 'warranty_months' => 120, 'size' => '510×360×340 мм'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function showerSystems(): array
    {
        return [
            ['name' => 'Душевая система Grohe Vitalio Start 250',
                'brand' => 'Grohe', 'price' => 24900, 'stock' => 11,
                'description' => 'Верхний душ Ø250 мм, ручной душ Vitalio Start, штанга 90 см.',
                'category_path' => ['душевые-sistemy', null],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенная', 'warranty_months' => 60, 'size' => 'тропик 250 мм'],
            ['name' => 'Душевая система Hansgrohe Crometta E 240 1jet',
                'brand' => 'Hansgrohe', 'price' => 32500, 'stock' => 7,
                'description' => 'Квадратная лейка 240×240 мм, Eco AirPower, форсунки QuickClean.',
                'category_path' => ['душевые-sistemy', null],
                'material' => 'Пластик усиленный', 'color' => 'Хром', 'install_type' => 'Настенная', 'warranty_months' => 60, 'size' => 'тропик 240 мм'],
            ['name' => 'Душевая система Damixa Origin Evo с термостатом',
                'brand' => 'Damixa', 'price' => 28900, 'stock' => 6,
                'description' => 'Точный термостат, ограничитель 38°С, переключатель тропик/ручная лейка.',
                'category_path' => ['душевые-sistemy', null],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенная', 'warranty_months' => 60, 'size' => 'тропик 220 мм'],
            ['name' => 'Душевая система Iddis Cloud с тропическим душем',
                'brand' => 'Iddis', 'price' => 14500, 'stock' => 18,
                'description' => 'Округлая лейка 200 мм, регулируемая штанга 70-110 см, силиконовый шланг.',
                'category_path' => ['душевые-sistemy', null],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенная', 'warranty_months' => 36, 'size' => 'тропик 200 мм'],
            ['name' => 'Душевая система Lemark Tropic LM7002C',
                'brand' => 'Lemark', 'price' => 9900, 'stock' => 25,
                'description' => 'Верхняя круглая лейка, классическая ручная лейка 3 режима, простой монтаж.',
                'category_path' => ['душевые-sistemy', null],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенная', 'warranty_months' => 24, 'size' => 'тропик 220 мм'],
            ['name' => 'Душевая система Roca Victoria Plus с поворотным изливом',
                'brand' => 'Roca', 'price' => 18700, 'stock' => 9,
                'description' => 'Совмещает функции ванна+душ, поворотный излив 195 мм, переключатель режимов.',
                'category_path' => ['душевые-sistemy', null],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенная', 'warranty_months' => 60, 'size' => 'тропик 200 мм'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function bathtubs(): array
    {
        return [
            ['name' => 'Ванна акриловая Roca Sureste 150×70',
                'brand' => 'Roca', 'price' => 19900, 'stock' => 7,
                'description' => 'Прямоугольная акриловая ванна 150×70 см, белый каркас и слив-перелив в комплекте.',
                'category_path' => ['ванны', null],
                'material' => 'Акрил', 'color' => 'Белый', 'install_type' => 'Напольная', 'warranty_months' => 120, 'size' => '1500×700×420 мм'],
            ['name' => 'Ванна стальная Vidima Сева Лайт 170×70',
                'brand' => 'Vidima', 'price' => 22500, 'stock' => 10,
                'description' => 'Эмалированная сталь 2.2 мм, антискользящее дно, прочное покрытие.',
                'category_path' => ['ванны', null],
                'material' => 'Сталь', 'color' => 'Белый', 'install_type' => 'Напольная', 'warranty_months' => 60, 'size' => '1700×700×400 мм'],
            ['name' => 'Ванна чугунная Roca Continental 150×70 с ножками',
                'brand' => 'Roca', 'price' => 38900, 'stock' => 5,
                'description' => 'Чугун с эмалированным покрытием, в комплекте регулируемые ножки.',
                'category_path' => ['ванны', null],
                'material' => 'Чугун', 'color' => 'Белый', 'install_type' => 'Напольная', 'warranty_months' => 240, 'size' => '1500×700×400 мм'],
            ['name' => 'Ванна угловая AM.PM Like 150×150 с гидромассажем',
                'brand' => 'AM.PM', 'price' => 89900, 'stock' => 2,
                'description' => 'Симметричная угловая модель с 6 форсунками, насос 0.9 кВт, подсветка LED.',
                'category_path' => ['ванны', null],
                'material' => 'Акрил', 'color' => 'Белый', 'install_type' => 'Угловая', 'warranty_months' => 60, 'size' => '1500×1500×620 мм'],
            ['name' => 'Ванна отдельностоящая Bette Form 180×80',
                'brand' => 'Bette', 'price' => 142900, 'stock' => 1,
                'description' => 'Премиальная сталь-эмаль Bette, овальная форма, поверхность Glaze Plus.',
                'category_path' => ['ванны', null],
                'material' => 'Сталь-эмаль', 'color' => 'Белый матовый', 'install_type' => 'Отдельностоящая', 'warranty_months' => 360, 'size' => '1800×800×450 мм'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function siphons(): array
    {
        return [
            ['name' => 'Сифон для раковины McAlpine Bottle Trap 1.1/4 латунный',
                'brand' => 'McAlpine', 'price' => 1290, 'stock' => 45,
                'description' => 'Бутылочный латунный сифон 32 мм с переливом, подходит к большинству моек.',
                'category_path' => ['сифоны', null],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 24, 'size' => '32 мм'],
            ['name' => 'Сифон Wirquin Pro Quick для ванны автоматический',
                'brand' => 'Wirquin', 'price' => 2890, 'stock' => 28,
                'description' => 'Автоматический click-clack для ванны 100×440 мм, гибкая гофра.',
                'category_path' => ['сифоны', null],
                'material' => 'Пластик ABS', 'color' => 'Белый', 'install_type' => 'Напольный', 'warranty_months' => 24, 'size' => '440 мм'],
            ['name' => 'Сифон Iddis для двойной мойки с переливом',
                'brand' => 'Iddis', 'price' => 950, 'stock' => 60,
                'description' => 'Универсальный сифон для двойной мойки с шаровым выпуском и переливом.',
                'category_path' => ['сифоны', null],
                'material' => 'Пластик ABS', 'color' => 'Белый', 'install_type' => 'Под мойку', 'warranty_months' => 24, 'size' => '40/50 мм'],
            ['name' => 'Сифон Geberit Bottle Trap 1.1/4" латунный',
                'brand' => 'Geberit', 'price' => 2650, 'stock' => 19,
                'description' => 'Латунный сифон с хромированным покрытием, угол подключения 90°.',
                'category_path' => ['сифоны', null],
                'material' => 'Латунь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 60, 'size' => '32 мм'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function hoses(): array
    {
        return [
            ['name' => 'Подводка для воды Tucai 1/2 дюйма 60 см нержавеющая',
                'brand' => 'Tucai', 'price' => 280, 'stock' => 95,
                'description' => 'Универсальная подводка с EPDM-уплотнителями и оплёткой из нержавеющей стали.',
                'category_path' => ['подводки', null],
                'material' => 'Нержавеющая сталь', 'color' => 'Серебристый', 'install_type' => 'Универсальная', 'warranty_months' => 24, 'size' => '600 мм'],
            ['name' => 'Подводка газовая Wari Gold 1/2" 100 см',
                'brand' => 'Wari', 'price' => 690, 'stock' => 70,
                'description' => 'Газовая подводка с жёлтой маркировкой, сертификат на газовую среду.',
                'category_path' => ['подводки', null],
                'material' => 'Нержавеющая сталь', 'color' => 'Жёлтый', 'install_type' => 'Газовая', 'warranty_months' => 60, 'size' => '1000 мм'],
            ['name' => 'Подводка для смесителя Iddis 80 см с гайкой М10',
                'brand' => 'Iddis', 'price' => 320, 'stock' => 80,
                'description' => 'Длинная подводка для удобного подключения смесителей с длинной шпилькой.',
                'category_path' => ['подводки', null],
                'material' => 'Нержавеющая сталь', 'color' => 'Серебристый', 'install_type' => 'Универсальная', 'warranty_months' => 36, 'size' => '800 мм'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function accessories(): array
    {
        return [
            ['name' => 'Полотенцесушитель Сунержа Аркус 600×500 мм',
                'brand' => 'Сунержа', 'price' => 6900, 'stock' => 16,
                'description' => 'Хромированный полотенцесушитель, водяной, межосевое 500 мм.',
                'category_path' => ['аксессуары', null],
                'material' => 'Нержавеющая сталь', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 120, 'size' => '600×500 мм'],
            ['name' => 'Дозатор Iddis Mirro для ванной комнаты',
                'brand' => 'Iddis', 'price' => 1290, 'stock' => 38,
                'description' => 'Стеклянный диспенсер на 250 мл с настенным держателем.',
                'category_path' => ['аксессуары', null],
                'material' => 'Стекло, металл', 'color' => 'Хром', 'install_type' => 'Настенный', 'warranty_months' => 24, 'size' => '250 мл'],
            ['name' => 'Держатель туалетной бумаги Roca Tempo с крышкой',
                'brand' => 'Roca', 'price' => 1990, 'stock' => 22,
                'description' => 'Закрытый держатель с матовым хром-покрытием, крепление на дюбели в комплекте.',
                'category_path' => ['аксессуары', null],
                'material' => 'Латунь', 'color' => 'Хром матовый', 'install_type' => 'Настенный', 'warranty_months' => 36, 'size' => '160×130 мм'],
            ['name' => 'Зеркало Cersanit Eko Plus 60 см с подсветкой',
                'brand' => 'Cersanit', 'price' => 8500, 'stock' => 12,
                'description' => 'Прямоугольное зеркало с LED-подсветкой 4000K и сенсорным выключателем.',
                'category_path' => ['аксессуары', null],
                'material' => 'Стекло, алюминий', 'color' => 'Серебристый', 'install_type' => 'Настенное', 'warranty_months' => 24, 'size' => '600×800 мм'],
        ];
    }

    private function makeSku(string $brand, int $seed): string
    {
        $brandCode = strtoupper(preg_replace('/[^A-Za-z]/', '', \Cocur\Slugify\Slugify::create()->slugify($brand))) ?: 'BRD';
        return sprintf('%s-%03d-XYZ', substr($brandCode, 0, 3), $seed);
    }

    private function expandDescription(string $name, string $brand, string $base): string
    {
        $extra1 = "Бренд {$brand} известен надёжностью и стабильным качеством материалов. Каждое изделие проходит входной контроль перед отгрузкой со склада, упаковано в индивидуальный картон с защитой от ударов.";
        $extra2 = 'В комплекте поставки — крепёжные элементы, прокладки и инструкция по установке на русском языке. Гарантия производителя действует с момента покупки и подтверждается чеком магазина.';
        $extra3 = "{$name} соответствует ГОСТ 25809-96 и подходит для использования в системах горячего и холодного водоснабжения. Рекомендуем применять входной фильтр для увеличения срока службы.";

        return "{$base}\n\n{$extra1}\n\n{$extra2}\n\n{$extra3}";
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function seedAttrs(Product $product, array $item): void
    {
        $attrs = [
            'Материал' => $item['material'],
            'Цвет' => $item['color'],
            'Тип установки' => $item['install_type'],
            'Размер' => $item['size'],
            'Гарантия (мес.)' => (string) $item['warranty_months'],
        ];

        foreach ($attrs as $name => $value) {
            ProductAttr::query()->updateOrCreate(
                ['product_id' => $product->id, 'name' => $name],
                ['value' => (string) $value],
            );
        }
    }

    private function seedImages(Product $product, SeedImageGenerator $gen, string $absDir, string $key, int $seed): void
    {
        if ($product->images()->exists()) {
            return;
        }

        // Маппинг slug категории на список Unsplash-URL по теме.
        $imagePool = $this->imagePoolFor($key);

        $totalImages = 1 + ($seed % 3); // 1..3 фото
        for ($i = 0; $i < $totalImages; $i++) {
            $url = $imagePool[($seed + $i) % count($imagePool)];
            ProductImage::query()->create([
                'product_id'   => $product->id,
                'path'         => $url,
                'external_url' => $url,
                'alt'          => mb_substr($product->name, 0, 125),
                'position'     => $i,
                'mime'         => 'image/jpeg',
                'width'        => 800,
                'height'       => 800,
                'bytes'        => 200_000,
            ]);
        }
    }

    /**
     * Список Unsplash-URL по slug-у категории. Изображения выбираются с
     * прямых CDN ссылок Unsplash и сохраняются как внешние URL,
     * чтобы не требовать хранилища `storage/app/public/seed/products`.
     *
     * @return list<string>
     */
    private function imagePoolFor(string $catSlug): array
    {
        return match ($catSlug) {
            'смесители' => [
                'https://images.unsplash.com/photo-1584622781867-bc4b66042f86?w=800',
                'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=800',
                'https://images.unsplash.com/photo-1565182999561-18d7dc61c393?w=800',
                'https://images.unsplash.com/photo-1564540583246-934409427776?w=800',
                'https://images.unsplash.com/photo-1620626011671-19eda63bbecf?w=800',
            ],
            'раковины' => [
                'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=800',
                'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?w=800',
                'https://images.unsplash.com/photo-1556909114-44e3e9399a2f?w=800',
                'https://images.unsplash.com/photo-1571942676516-f25b1b48e8b1?w=800',
            ],
            'унитазы' => [
                'https://images.unsplash.com/photo-1564540583246-934409427776?w=800',
                'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?w=800',
                'https://images.unsplash.com/photo-1556909114-44e3e9399a2f?w=800',
            ],
            'душевые-sistemy', 'душевые-системы' => [
                'https://images.unsplash.com/photo-1584622781867-bc4b66042f86?w=800',
                'https://images.unsplash.com/photo-1565538810643-b5bdb714032a?w=800',
                'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=800',
                'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=800',
            ],
            'ванны' => [
                'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=800',
                'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?w=800',
                'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62?w=800',
            ],
            'сифоны', 'подводки' => [
                'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=800',
                'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=800',
                'https://images.unsplash.com/photo-1584622781867-bc4b66042f86?w=800',
            ],
            'аксессуары' => [
                'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62?w=800',
                'https://images.unsplash.com/photo-1556909114-44e3e9399a2f?w=800',
                'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=800',
            ],
            default => [
                'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=800',
                'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=800',
                'https://images.unsplash.com/photo-1584622781867-bc4b66042f86?w=800',
            ],
        };
    }
}
