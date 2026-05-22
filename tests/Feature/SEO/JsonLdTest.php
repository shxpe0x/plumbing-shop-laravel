<?php

declare(strict_types=1);

namespace Tests\Feature\SEO;

use Tests\TestCase;

/**
 * Покрывает задачу 18.5 (JSON-LD микроразметка) — Requirement 21.7.
 *
 * Партиалы `seo._product_jsonld` и `seo._review_jsonld` должны выводить
 * `<script type="application/ld+json">` с корректными сущностями
 * schema.org Product и Review.
 */
final class JsonLdTest extends TestCase
{
    public function test_product_jsonld_partial_renders_schema_org_product(): void
    {
        $product = (object) [
            'name'        => 'Смеситель Grohe Eurosmart',
            'slug'        => 'smesitel-grohe-eurosmart',
            'price'       => '5499.00',
            'image'       => 'images/products/grohe-eurosmart.jpg',
            'description' => 'Однорычажный смеситель для кухни',
            'sku'         => 'GR-EUR-001',
            'brand'       => 'Grohe',
            'stock'       => 7,
        ];

        $html = view('seo._product_jsonld', ['product' => $product])->render();

        $this->assertStringContainsString('<script type="application/ld+json">', $html);
        $this->assertStringContainsString('</script>', $html);
        $this->assertStringContainsString('"Product"', $html);
        $this->assertStringContainsString('Смеситель Grohe Eurosmart', $html);
        $this->assertStringContainsString('GR-EUR-001', $html);

        $json = $this->extractJsonLd($html);

        $this->assertSame('https://schema.org', $json['@context']);
        $this->assertSame('Product', $json['@type']);
        $this->assertSame('Смеситель Grohe Eurosmart', $json['name']);
        $this->assertSame('GR-EUR-001', $json['sku']);
        $this->assertSame('Однорычажный смеситель для кухни', $json['description']);

        $this->assertIsArray($json['brand']);
        $this->assertSame('Brand', $json['brand']['@type']);
        $this->assertSame('Grohe', $json['brand']['name']);

        $this->assertIsArray($json['offers']);
        $this->assertSame('Offer', $json['offers']['@type']);
        $this->assertSame('5499.00', $json['offers']['price']);
        $this->assertSame('RUB', $json['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $json['offers']['availability']);

        $this->assertArrayHasKey('image', $json);
        $this->assertStringContainsString('grohe-eurosmart.jpg', (string) $json['image']);
    }

    public function test_product_jsonld_partial_marks_out_of_stock_when_stock_is_zero(): void
    {
        $product = (object) [
            'name'        => 'Раковина Roca',
            'slug'        => 'rakovina-roca',
            'price'       => '999.99',
            'image'       => 'images/products/roca.jpg',
            'description' => 'Раковина с пьедесталом',
            'sku'         => 'ROCA-OOS-1',
            'brand'       => 'Roca',
            'stock'       => 0,
        ];

        $html = view('seo._product_jsonld', ['product' => $product])->render();
        $json = $this->extractJsonLd($html);

        $this->assertSame('https://schema.org/OutOfStock', $json['offers']['availability']);
    }

    public function test_review_jsonld_partial_renders_schema_org_review(): void
    {
        $review = (object) [
            'author' => 'Иван Иванов',
            'rating' => 5,
            'text'   => 'Отличный товар, рекомендую!',
        ];

        $html = view('seo._review_jsonld', ['review' => $review])->render();

        $this->assertStringContainsString('<script type="application/ld+json">', $html);
        $this->assertStringContainsString('</script>', $html);
        $this->assertStringContainsString('"Review"', $html);
        $this->assertStringContainsString('"ratingValue"', $html);

        $json = $this->extractJsonLd($html);

        $this->assertSame('https://schema.org', $json['@context']);
        $this->assertSame('Review', $json['@type']);

        $this->assertIsArray($json['author']);
        $this->assertSame('Person', $json['author']['@type']);
        $this->assertSame('Иван Иванов', $json['author']['name']);

        $this->assertIsArray($json['reviewRating']);
        $this->assertSame('Rating', $json['reviewRating']['@type']);
        $this->assertSame(5, $json['reviewRating']['ratingValue']);
        $this->assertSame(5, $json['reviewRating']['bestRating']);
        $this->assertSame(1, $json['reviewRating']['worstRating']);

        $this->assertSame('Отличный товар, рекомендую!', $json['reviewBody']);
    }

    /**
     * Извлекает и парсит JSON-LD payload из <script type="application/ld+json">.
     *
     * @return array<string, mixed>
     */
    private function extractJsonLd(string $html): array
    {
        $matched = preg_match(
            '#<script\s+type="application/ld\+json">(.*?)</script>#s',
            $html,
            $m
        );
        $this->assertSame(1, $matched, 'Партиал должен содержать ровно один <script type="application/ld+json">.');

        /** @var mixed $decoded */
        $decoded = json_decode($m[1], true);
        $this->assertIsArray($decoded, 'Содержимое <script> должно быть валидным JSON-объектом.');

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
