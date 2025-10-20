# Laravel Orchid 통합 가이드

이 가이드는 Laravel Orchid 관리자 패널에서 Entities Memo 패키지를 사용하는 방법을 설명합니다.

## 목차

1. [기본 설정](#기본-설정)
2. [Screen에서 메모 표시](#screen에서-메모-표시)
3. [Form에서 메모 편집](#form에서-메모-편집)
4. [Table에서 메모 컬럼](#table에서-메모-컬럼)
5. [고급 패턴](#고급-패턴)
6. [실전 예시](#실전-예시)

## 기본 설정

### 1. Orchid 설치

```bash
composer require orchid/platform
php artisan orchid:install
```

### 2. 모델 준비

```php
use Illuminate\Database\Eloquent\Model;
use EntitiesMemo\Traits\HasMemos;
use Orchid\Screen\AsSource;

class Product extends Model
{
    use HasMemos, AsSource;

    protected $fillable = ['name', 'price', 'description'];
}
```

## Screen에서 메모 표시

### 기본 표시

```php
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Fields\Select;
use App\Models\Product;

class ProductEditScreen extends Screen
{
    public $product;

    public function query(Product $product): array
    {
        // 메모를 포함하여 로드
        $product->load('memos');

        return [
            'product' => $product,
            // 메모를 별도로 전달
            'product_memos' => $product->getMemosArray(),
        ];
    }

    public function layout(): array
    {
        return [
            Layout::rows([
                Input::make('product.name')
                    ->title('상품명')
                    ->required(),

                Input::make('product.price')
                    ->title('가격')
                    ->type('number'),

                // 메모 필드들
                Input::make('memos.color')
                    ->title('색상')
                    ->value($this->product->getMemo('color')),

                Select::make('memos.size')
                    ->title('사이즈')
                    ->options([
                        'S' => 'Small',
                        'M' => 'Medium',
                        'L' => 'Large',
                        'XL' => 'Extra Large',
                    ])
                    ->value($this->product->getMemo('size')),

                Input::make('memos.weight')
                    ->title('무게 (g)')
                    ->type('number')
                    ->value($this->product->getMemo('weight')),

                TextArea::make('memos.specifications')
                    ->title('상세 스펙')
                    ->rows(5)
                    ->value($this->product->getMemo('specifications')),
            ]),
        ];
    }

    public function save(Product $product, Request $request)
    {
        // 기본 필드 저장
        $product->fill($request->get('product'))->save();

        // 메모 저장
        $memos = $request->get('memos', []);
        foreach ($memos as $key => $value) {
            if (!empty($value)) {
                $type = $this->inferMemoType($key);
                $product->setMemo($key, $value, $type);
            }
        }

        Toast::info('상품이 저장되었습니다.');
        return redirect()->route('platform.products');
    }

    private function inferMemoType(string $key): MemoType
    {
        return match($key) {
            'weight', 'stock_quantity' => MemoType::INTEGER,
            'price_multiplier' => MemoType::FLOAT,
            'featured', 'available' => MemoType::BOOLEAN,
            'tags', 'categories' => MemoType::ARRAY,
            'specifications', 'description' => MemoType::TEXT,
            default => MemoType::STRING,
        };
    }
}
```

## Form에서 메모 편집

### 동적 메모 필드 레이아웃

```php
use Orchid\Screen\Layouts\Rows;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\CheckBox;

class ProductMemoLayout extends Rows
{
    protected function fields(): array
    {
        return [
            Input::make('memos.color')
                ->title('색상')
                ->placeholder('예: Red, Blue, Green'),

            Input::make('memos.material')
                ->title('재질')
                ->placeholder('예: Cotton, Polyester'),

            Input::make('memos.weight')
                ->title('무게 (g)')
                ->type('number'),

            CheckBox::make('memos.waterproof')
                ->title('방수')
                ->placeholder('방수 기능 여부')
                ->sendTrueOrFalse(),

            Input::make('memos.warranty_months')
                ->title('보증 기간 (개월)')
                ->type('number'),

            TextArea::make('memos.care_instructions')
                ->title('관리 방법')
                ->rows(3),
        ];
    }
}

// Screen에서 사용
class ProductEditScreen extends Screen
{
    public function layout(): array
    {
        return [
            Layout::rows([
                Input::make('product.name')->title('상품명'),
                Input::make('product.price')->title('가격'),
            ]),

            // 메모 레이아웃
            ProductMemoLayout::class,
        ];
    }
}
```

### Listener를 통한 자동 저장

```php
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;

class ProductEditScreen extends Screen
{
    public function layout(): array
    {
        return [
            Layout::rows([
                // 기본 필드
                Input::make('product.name')->title('상품명'),

                // 메모 필드 - Listener로 자동 저장
                Input::make('memos.sku')
                    ->title('SKU')
                    ->value($this->product->getMemo('sku'))
                    ->addBeforeRender(function () {
                        $this->set('listener', 'saveMemo');
                    }),
            ]),
        ];
    }

    /**
     * Listener: 메모 자동 저장
     */
    public function saveMemo(Product $product, Request $request): void
    {
        $memos = $request->get('memos', []);

        foreach ($memos as $key => $value) {
            if (!is_null($value)) {
                $product->setMemo($key, $value);
            }
        }
    }
}
```

## Table에서 메모 컬럼

### TD 컬럼으로 메모 표시

```php
use Orchid\Screen\TD;
use Orchid\Screen\Layouts\Table;

class ProductListLayout extends Table
{
    protected $target = 'products';

    protected function columns(): array
    {
        return [
            TD::make('name', '상품명')
                ->render(fn (Product $product) => $product->name),

            TD::make('price', '가격')
                ->render(fn (Product $product) => number_format($product->price) . '원'),

            // 메모 컬럼
            TD::make('color', '색상')
                ->render(fn (Product $product) =>
                    $product->getMemo('color', '-')
                ),

            TD::make('size', '사이즈')
                ->render(fn (Product $product) =>
                    $product->getMemo('size', '-')
                ),

            TD::make('stock', '재고')
                ->render(fn (Product $product) =>
                    $product->getMemo('stock_quantity', 0)
                ),

            TD::make('featured', '추천')
                ->render(fn (Product $product) =>
                    $product->getMemo('featured', false)
                        ? '<span class="badge badge-success">추천</span>'
                        : '<span class="badge badge-secondary">일반</span>'
                )
                ->cantHide(),

            TD::make('actions', '작업')
                ->render(fn (Product $product) =>
                    Link::make('수정')
                        ->route('platform.products.edit', $product)
                ),
        ];
    }
}
```

### 메모 필터링

```php
use Orchid\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class ProductColorFilter extends Filter
{
    public $parameters = ['color'];

    public function name(): string
    {
        return '색상';
    }

    public function run(Builder $builder): Builder
    {
        return $builder->whereMemo('color', $this->request->get('color'));
    }

    public function display(): array
    {
        return [
            Select::make('color')
                ->options([
                    'Red' => '빨강',
                    'Blue' => '파랑',
                    'Green' => '초록',
                    'Black' => '검정',
                    'White' => '흰색',
                ])
                ->empty('전체')
                ->title('색상 필터'),
        ];
    }
}

// Screen에서 사용
class ProductListScreen extends Screen
{
    public function query(): array
    {
        return [
            'products' => Product::with('memos')
                ->filters([ProductColorFilter::class])
                ->paginate(),
        ];
    }
}
```

## 고급 패턴

### 1. 메모 필드 헬퍼 클래스

```php
namespace App\Orchid\Helpers;

use EntitiesMemo\Support\MemoType;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Fields\CheckBox;
use Orchid\Screen\Fields\Select;

class MemoField
{
    /**
     * 메모 필드 생성
     */
    public static function make(
        string $key,
        string $title,
        MemoType $type = MemoType::STRING,
        array $options = []
    ): Field {
        return match($type) {
            MemoType::INTEGER => self::integer($key, $title, $options),
            MemoType::FLOAT => self::float($key, $title, $options),
            MemoType::BOOLEAN => self::boolean($key, $title, $options),
            MemoType::TEXT => self::text($key, $title, $options),
            MemoType::ARRAY => self::select($key, $title, $options),
            default => self::string($key, $title, $options),
        };
    }

    public static function string(string $key, string $title, array $options = []): Input
    {
        return Input::make("memos.{$key}")
            ->title($title)
            ->placeholder($options['placeholder'] ?? '');
    }

    public static function integer(string $key, string $title, array $options = []): Input
    {
        return Input::make("memos.{$key}")
            ->title($title)
            ->type('number')
            ->min($options['min'] ?? 0)
            ->max($options['max'] ?? null);
    }

    public static function float(string $key, string $title, array $options = []): Input
    {
        return Input::make("memos.{$key}")
            ->title($title)
            ->type('number')
            ->step('0.01');
    }

    public static function boolean(string $key, string $title, array $options = []): CheckBox
    {
        return CheckBox::make("memos.{$key}")
            ->title($title)
            ->placeholder($options['placeholder'] ?? '')
            ->sendTrueOrFalse();
    }

    public static function text(string $key, string $title, array $options = []): TextArea
    {
        return TextArea::make("memos.{$key}")
            ->title($title)
            ->rows($options['rows'] ?? 5);
    }

    public static function select(string $key, string $title, array $options = []): Select
    {
        return Select::make("memos.{$key}")
            ->title($title)
            ->options($options['options'] ?? [])
            ->multiple($options['multiple'] ?? false);
    }
}

// 사용 예시
class ProductEditScreen extends Screen
{
    public function layout(): array
    {
        return [
            Layout::rows([
                MemoField::make('color', '색상'),
                MemoField::make('weight', '무게 (g)', MemoType::INTEGER),
                MemoField::make('price_discount', '할인율', MemoType::FLOAT),
                MemoField::make('featured', '추천 상품', MemoType::BOOLEAN),
                MemoField::make('tags', '태그', MemoType::ARRAY, [
                    'options' => [
                        'new' => '신상품',
                        'sale' => '세일',
                        'popular' => '인기',
                    ],
                    'multiple' => true,
                ]),
            ]),
        ];
    }
}
```

### 2. 메모 관리 Screen

```php
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class EntityMemosScreen extends Screen
{
    public $entity;

    public function query($entityType, $entityId): array
    {
        $modelClass = $this->resolveModelClass($entityType);
        $entity = $modelClass::with('memos')->findOrFail($entityId);

        return [
            'entity' => $entity,
            'memos' => $entity->memos,
        ];
    }

    public function layout(): array
    {
        return [
            Layout::table('memos', [
                TD::make('key', '키'),
                TD::make('type', '타입')
                    ->render(fn ($memo) => $memo->type->value),
                TD::make('value', '값')
                    ->render(fn ($memo) => $this->formatValue($memo)),
                TD::make('updated_at', '수정일')
                    ->render(fn ($memo) => $memo->updated_at->format('Y-m-d H:i')),
                TD::make('actions', '작업')
                    ->render(fn ($memo) =>
                        Button::make('삭제')
                            ->icon('trash')
                            ->confirm('정말 삭제하시겠습니까?')
                            ->method('deleteMemo', ['key' => $memo->key])
                    ),
            ]),

            Layout::modal('addMemoModal', [
                Layout::rows([
                    Input::make('key')->title('키')->required(),
                    Input::make('value')->title('값')->required(),
                    Select::make('type')
                        ->title('타입')
                        ->options(array_combine(
                            MemoType::all(),
                            MemoType::all()
                        ))
                        ->required(),
                ]),
            ])
                ->title('메모 추가')
                ->applyButton('추가')
                ->closeButton('취소'),
        ];
    }

    public function addMemo(Request $request)
    {
        $this->entity->setMemo(
            $request->input('key'),
            $request->input('value'),
            MemoType::from($request->input('type'))
        );

        Toast::success('메모가 추가되었습니다.');
    }

    public function deleteMemo(string $key)
    {
        $this->entity->deleteMemo($key);
        Toast::success('메모가 삭제되었습니다.');
    }

    private function formatValue($memo): string
    {
        $value = $memo->casted_value;

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if (is_bool($value)) {
            return $value ? '예' : '아니오';
        }

        return (string) $value;
    }
}
```

### 3. 메모 기반 동적 필드

```php
class DynamicProductLayout extends Rows
{
    private Product $product;

    public function __construct(Product $product)
    {
        $this->product = $product;
    }

    protected function fields(): array
    {
        // 제품 카테고리에 따른 동적 메모 필드
        $category = $this->product->getMemo('category');

        $fields = [
            Input::make('product.name')->title('상품명'),
            Input::make('product.price')->title('가격'),
        ];

        // 카테고리별 메모 필드 추가
        $categoryFields = match($category) {
            'electronics' => $this->getElectronicsFields(),
            'clothing' => $this->getClothingFields(),
            'food' => $this->getFoodFields(),
            default => [],
        };

        return array_merge($fields, $categoryFields);
    }

    private function getElectronicsFields(): array
    {
        return [
            Input::make('memos.warranty_months')
                ->title('보증 기간 (개월)')
                ->type('number'),
            Input::make('memos.power_consumption')
                ->title('소비전력 (W)')
                ->type('number'),
            CheckBox::make('memos.battery_included')
                ->title('배터리 포함')
                ->sendTrueOrFalse(),
        ];
    }

    private function getClothingFields(): array
    {
        return [
            Select::make('memos.size')
                ->title('사이즈')
                ->options(['S' => 'S', 'M' => 'M', 'L' => 'L', 'XL' => 'XL']),
            Input::make('memos.color')->title('색상'),
            Input::make('memos.material')->title('소재'),
        ];
    }

    private function getFoodFields(): array
    {
        return [
            Input::make('memos.expiry_date')
                ->title('유통기한')
                ->type('date'),
            Input::make('memos.calories')
                ->title('칼로리')
                ->type('number'),
            TextArea::make('memos.ingredients')
                ->title('원재료'),
        ];
    }
}
```

## 실전 예시

### E-Commerce 제품 관리

```php
class ProductScreen extends Screen
{
    public $product;

    public function query(Product $product): array
    {
        return [
            'product' => $product->load('memos'),
        ];
    }

    public function layout(): array
    {
        return [
            Layout::tabs([
                '기본 정보' => [
                    Layout::rows([
                        Input::make('product.name')->title('상품명')->required(),
                        Input::make('product.price')->title('가격')->required(),
                        TextArea::make('product.description')->title('설명'),
                    ]),
                ],

                '상세 스펙' => [
                    Layout::rows([
                        MemoField::make('brand', '브랜드'),
                        MemoField::make('model', '모델명'),
                        MemoField::make('color', '색상'),
                        MemoField::make('weight', '무게 (g)', MemoType::INTEGER),
                        MemoField::make('dimensions', '크기 (가로x세로x높이)'),
                        MemoField::make('material', '소재'),
                    ]),
                ],

                '재고 및 배송' => [
                    Layout::rows([
                        MemoField::make('stock_quantity', '재고 수량', MemoType::INTEGER),
                        MemoField::make('reorder_level', '재주문 레벨', MemoType::INTEGER),
                        MemoField::make('shipping_weight', '배송 무게 (g)', MemoType::INTEGER),
                        MemoField::make('free_shipping', '무료배송', MemoType::BOOLEAN),
                        MemoField::make('delivery_days', '배송 소요일', MemoType::INTEGER),
                    ]),
                ],

                'SEO' => [
                    Layout::rows([
                        MemoField::make('meta_title', 'Meta 제목'),
                        MemoField::make('meta_description', 'Meta 설명', MemoType::TEXT),
                        MemoField::make('meta_keywords', 'Meta 키워드'),
                        MemoField::make('og_image', 'OG 이미지 URL'),
                    ]),
                ],

                '기타 옵션' => [
                    Layout::rows([
                        MemoField::make('featured', '추천 상품', MemoType::BOOLEAN),
                        MemoField::make('new_arrival', '신상품', MemoType::BOOLEAN),
                        MemoField::make('on_sale', '세일 중', MemoType::BOOLEAN),
                        MemoField::make('discount_rate', '할인율 (%)', MemoType::FLOAT),
                        MemoField::make('tags', '태그', MemoType::ARRAY, [
                            'options' => [
                                'popular' => '인기',
                                'best_seller' => '베스트셀러',
                                'limited' => '한정판',
                            ],
                            'multiple' => true,
                        ]),
                    ]),
                ],
            ]),
        ];
    }

    public function save(Product $product, Request $request)
    {
        // 기본 필드 저장
        $product->fill($request->get('product'))->save();

        // 메모 저장
        $memos = $request->get('memos', []);
        foreach ($memos as $key => $value) {
            if (!is_null($value)) {
                $type = $this->getMemoType($key);
                $product->setMemo($key, $value, $type);
            }
        }

        Toast::success('상품이 저장되었습니다.');
        return redirect()->route('platform.products');
    }

    private function getMemoType(string $key): MemoType
    {
        $typeMap = [
            'weight' => MemoType::INTEGER,
            'stock_quantity' => MemoType::INTEGER,
            'reorder_level' => MemoType::INTEGER,
            'shipping_weight' => MemoType::INTEGER,
            'delivery_days' => MemoType::INTEGER,
            'discount_rate' => MemoType::FLOAT,
            'featured' => MemoType::BOOLEAN,
            'new_arrival' => MemoType::BOOLEAN,
            'on_sale' => MemoType::BOOLEAN,
            'free_shipping' => MemoType::BOOLEAN,
            'tags' => MemoType::ARRAY,
            'meta_description' => MemoType::TEXT,
        ];

        return $typeMap[$key] ?? MemoType::STRING;
    }
}
```

### 사용자 프로필 관리

```php
class UserProfileScreen extends Screen
{
    public $user;

    public function layout(): array
    {
        return [
            Layout::columns([
                Layout::rows([
                    Input::make('user.name')->title('이름'),
                    Input::make('user.email')->title('이메일'),
                ]),

                Layout::rows([
                    MemoField::make('bio', '자기소개', MemoType::TEXT),
                    MemoField::make('birth_year', '출생년도', MemoType::INTEGER),
                    MemoField::make('phone', '전화번호'),
                    MemoField::make('address', '주소'),
                ]),
            ]),

            Layout::rows([
                MemoField::make('newsletter', '뉴스레터 구독', MemoType::BOOLEAN),
                MemoField::make('notifications', '알림 허용', MemoType::BOOLEAN),
                MemoField::make('theme', '테마', MemoType::STRING, [
                    'options' => [
                        'light' => '라이트',
                        'dark' => '다크',
                        'auto' => '자동',
                    ],
                ]),
            ]),
        ];
    }

    public function save(User $user, Request $request)
    {
        $user->fill($request->get('user'))->save();

        $memos = $request->get('memos', []);
        foreach ($memos as $key => $value) {
            $type = match($key) {
                'birth_year' => MemoType::INTEGER,
                'newsletter', 'notifications' => MemoType::BOOLEAN,
                'bio' => MemoType::TEXT,
                default => MemoType::STRING,
            };

            $user->setMemo($key, $value, $type);
        }

        Toast::success('프로필이 업데이트되었습니다.');
    }
}
```

## 팁 & 베스트 프랙티스

### 1. Eager Loading

```php
// ❌ 나쁜 예
public function query(): array
{
    return [
        'products' => Product::paginate(),
    ];
}

// ✅ 좋은 예
public function query(): array
{
    return [
        'products' => Product::with('memos')->paginate(),
    ];
}
```

### 2. 메모 기본값 설정

```php
public function query(Product $product): array
{
    // 메모가 없을 때 기본값 미리 설정
    $product->setMemo('stock_quantity', 0, MemoType::INTEGER);
    $product->setMemo('featured', false, MemoType::BOOLEAN);

    return ['product' => $product];
}
```

### 3. 검증 규칙

```php
public function save(Product $product, Request $request)
{
    $request->validate([
        'product.name' => 'required|string|max:255',
        'memos.weight' => 'nullable|integer|min:0',
        'memos.color' => 'nullable|string|max:50',
        'memos.stock_quantity' => 'required|integer|min:0',
    ]);

    // 저장 로직...
}
```

이제 Orchid에서 Entities Memo를 완벽하게 활용할 수 있습니다! 🎉
