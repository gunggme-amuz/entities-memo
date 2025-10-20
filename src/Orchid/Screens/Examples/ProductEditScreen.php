<?php

namespace EntitiesMemo\Orchid\Screens\Examples;

use Orchid\Screen\Screen;
use Orchid\Screen\Actions\Button;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\TextArea;
use EntitiesMemo\Orchid\MemoField;
use EntitiesMemo\Support\MemoType;
use Illuminate\Http\Request;

/**
 * 제품 편집 Screen 예제
 *
 * 이 클래스는 Orchid에서 메모를 사용하는 방법을 보여주는 예제입니다.
 * 실제 프로젝트에서는 App\Orchid\Screens 디렉토리에 복사하여 사용하세요.
 */
class ProductEditScreen extends Screen
{
    public $product;

    /**
     * Display header name.
     */
    public function name(): string
    {
        return $this->product->exists ? '제품 수정' : '제품 추가';
    }

    /**
     * Display header description.
     */
    public function description(): string
    {
        return '제품 정보 및 메모 관리';
    }

    /**
     * Query data.
     */
    public function query($product): array
    {
        // Note: $product는 실제로는 Product 모델이어야 합니다
        // 이 예제에서는 타입 힌트를 생략했습니다

        if (method_exists($product, 'load')) {
            $product->load('memos');
        }

        return [
            'product' => $product,
        ];
    }

    /**
     * Button commands.
     */
    public function commandBar(): array
    {
        return [
            Button::make('저장')
                ->icon('check')
                ->method('save'),

            Button::make('삭제')
                ->icon('trash')
                ->method('remove')
                ->canSee($this->product->exists)
                ->confirm('정말 삭제하시겠습니까?'),
        ];
    }

    /**
     * Views.
     */
    public function layout(): array
    {
        return [
            Layout::tabs([
                '기본 정보' => [
                    Layout::rows([
                        Input::make('product.name')
                            ->title('상품명')
                            ->required()
                            ->placeholder('상품명을 입력하세요'),

                        Input::make('product.price')
                            ->title('가격')
                            ->type('number')
                            ->required()
                            ->placeholder('0'),

                        TextArea::make('product.description')
                            ->title('설명')
                            ->rows(5)
                            ->placeholder('상품 설명을 입력하세요'),
                    ]),
                ],

                '상세 스펙' => [
                    Layout::rows([
                        MemoField::make('brand', '브랜드', MemoType::STRING, [
                            'placeholder' => '브랜드명',
                            'help' => '제품 브랜드를 입력하세요',
                        ]),

                        MemoField::make('model', '모델명', MemoType::STRING, [
                            'placeholder' => '모델명',
                        ]),

                        MemoField::make('color', '색상', MemoType::STRING, [
                            'placeholder' => '예: Red, Blue, Black',
                        ]),

                        MemoField::make('weight', '무게 (g)', MemoType::INTEGER, [
                            'min' => 0,
                            'help' => '그램 단위로 입력하세요',
                        ]),

                        MemoField::make('dimensions', '크기', MemoType::STRING, [
                            'placeholder' => '가로x세로x높이 (cm)',
                        ]),

                        MemoField::make('material', '소재', MemoType::STRING, [
                            'placeholder' => '예: Cotton, Polyester',
                        ]),
                    ]),
                ],

                '재고 및 배송' => [
                    Layout::rows([
                        MemoField::make('stock_quantity', '재고 수량', MemoType::INTEGER, [
                            'min' => 0,
                            'required' => true,
                            'help' => '현재 재고 수량',
                        ]),

                        MemoField::make('reorder_level', '재주문 레벨', MemoType::INTEGER, [
                            'min' => 0,
                            'help' => '이 수량 이하가 되면 재주문 알림',
                        ]),

                        MemoField::make('shipping_weight', '배송 무게 (g)', MemoType::INTEGER, [
                            'min' => 0,
                            'help' => '포장 포함 배송 무게',
                        ]),

                        MemoField::make('free_shipping', '무료배송', MemoType::BOOLEAN, [
                            'placeholder' => '무료배송 상품',
                        ]),

                        MemoField::make('delivery_days', '배송 소요일', MemoType::INTEGER, [
                            'min' => 1,
                            'max' => 30,
                            'help' => '평균 배송 소요 기간 (영업일 기준)',
                        ]),
                    ]),
                ],

                'SEO' => [
                    Layout::rows([
                        MemoField::make('meta_title', 'Meta 제목', MemoType::STRING, [
                            'placeholder' => 'SEO를 위한 페이지 제목',
                            'help' => '검색 엔진에 표시될 제목 (60자 이내 권장)',
                        ]),

                        MemoField::make('meta_description', 'Meta 설명', MemoType::TEXT, [
                            'rows' => 3,
                            'placeholder' => 'SEO를 위한 페이지 설명',
                            'help' => '검색 엔진에 표시될 설명 (160자 이내 권장)',
                        ]),

                        MemoField::make('meta_keywords', 'Meta 키워드', MemoType::STRING, [
                            'placeholder' => 'keyword1, keyword2, keyword3',
                            'help' => '쉼표로 구분된 키워드',
                        ]),

                        MemoField::make('og_image', 'OG 이미지 URL', MemoType::STRING, [
                            'placeholder' => 'https://example.com/image.jpg',
                            'help' => 'SNS 공유 시 표시될 이미지',
                        ]),
                    ]),
                ],

                '기타 옵션' => [
                    Layout::rows([
                        MemoField::make('featured', '추천 상품', MemoType::BOOLEAN, [
                            'placeholder' => '메인 페이지에 노출',
                        ]),

                        MemoField::make('new_arrival', '신상품', MemoType::BOOLEAN, [
                            'placeholder' => '신상품 배지 표시',
                        ]),

                        MemoField::make('on_sale', '세일 중', MemoType::BOOLEAN, [
                            'placeholder' => '세일 배지 표시',
                        ]),

                        MemoField::make('discount_rate', '할인율 (%)', MemoType::FLOAT, [
                            'min' => 0,
                            'max' => 100,
                            'step' => 0.1,
                            'help' => '할인율 (0-100)',
                        ]),
                    ]),
                ],
            ]),
        ];
    }

    /**
     * 저장 메소드
     */
    public function save(Request $request)
    {
        // 유효성 검사
        $request->validate([
            'product.name' => 'required|string|max:255',
            'product.price' => 'required|numeric|min:0',
            'memos.stock_quantity' => 'nullable|integer|min:0',
            'memos.weight' => 'nullable|integer|min:0',
            'memos.discount_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        // 제품 기본 정보 저장
        $this->product->fill($request->get('product'))->save();

        // 메모 저장
        $memos = $request->get('memos', []);
        $this->saveMemos($this->product, $memos);

        Toast::success('제품이 저장되었습니다.');

        return redirect()->route('platform.products');
    }

    /**
     * 메모 저장 헬퍼
     */
    private function saveMemos($product, array $memos): void
    {
        $typeMap = [
            // 정수형
            'weight' => MemoType::INTEGER,
            'stock_quantity' => MemoType::INTEGER,
            'reorder_level' => MemoType::INTEGER,
            'shipping_weight' => MemoType::INTEGER,
            'delivery_days' => MemoType::INTEGER,

            // 실수형
            'discount_rate' => MemoType::FLOAT,

            // 불린형
            'featured' => MemoType::BOOLEAN,
            'new_arrival' => MemoType::BOOLEAN,
            'on_sale' => MemoType::BOOLEAN,
            'free_shipping' => MemoType::BOOLEAN,

            // 텍스트형
            'meta_description' => MemoType::TEXT,
        ];

        foreach ($memos as $key => $value) {
            // null이나 빈 문자열은 스킵
            if (is_null($value) || $value === '') {
                continue;
            }

            $type = $typeMap[$key] ?? MemoType::STRING;
            $product->setMemo($key, $value, $type);
        }
    }

    /**
     * 삭제 메소드
     */
    public function remove()
    {
        $this->product->delete();

        Toast::success('제품이 삭제되었습니다.');

        return redirect()->route('platform.products');
    }
}
