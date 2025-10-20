# Laravel Entities Memo

[![Latest Version on Packagist](https://img.shields.io/packagist/v/amuzcorp/entities-memo.svg?style=flat-square)](https://packagist.org/packages/amuzcorp/entities-memo)
[![Total Downloads](https://img.shields.io/packagist/dt/amuzcorp/entities-memo.svg?style=flat-square)](https://packagist.org/packages/amuzcorp/entities-memo)

라라벨 Eloquent 모델에 동적 속성을 추가할 수 있는 유연하고 강력한 패키지입니다. Polymorphic relationship을 활용하여 어떤 모델이든 런타임에 타입 안전한 속성을 추가할 수 있습니다.

## 주요 특징

- 🎯 **Polymorphic 기반**: 어떤 Eloquent 모델이든 동적 속성 추가
- 🔒 **타입 안정성**: 9가지 타입 지원 (string, integer, float, boolean, array, json, text, date, datetime)
- ⚡ **성능 최적화**: Eager loading, 인덱싱, 검색 최적화
- 🔍 **강력한 검색**: 키, 값, 타입별 필터링 및 검색
- 🎨 **직관적인 API**: Magic properties, Fluent interface
- 🧪 **완전한 테스트**: 100% 테스트 커버리지
- 📦 **배치 작업**: 트랜잭션 지원, 동기화, 병합, 복제

## 설치

Composer를 통해 패키지를 설치합니다:

```bash
composer require amuzcorp/entities-memo
```

마이그레이션을 실행합니다:

```bash
php artisan migrate
```

설정 파일을 발행하려면 (선택사항):

```bash
php artisan vendor:publish --tag=entities-memo-config
```

## 기본 사용법

### 1. 모델에 Trait 추가

```php
use Illuminate\Database\Eloquent\Model;
use EntitiesMemo\Traits\HasMemos;

class User extends Model
{
    use HasMemos;
}
```

### 2. 메모 추가 및 조회

```php
$user = User::find(1);

// 메모 추가
$user->setMemo('nickname', 'CodeMaster');
$user->setMemo('level', 42, MemoType::INTEGER);
$user->setMemo('premium', true, MemoType::BOOLEAN);

// 메모 조회
$nickname = $user->getMemo('nickname'); // "CodeMaster"
$level = $user->getMemo('level'); // 42 (integer)
$isPremium = $user->getMemo('premium'); // true (boolean)

// 기본값 지정
$bio = $user->getMemo('bio', 'No bio available');
```

### 3. Magic Properties

```php
// Magic getter/setter 사용
$user->memo_nickname = 'NewNick';
echo $user->memo_nickname; // "NewNick"

// isset/unset 지원
if (isset($user->memo_nickname)) {
    unset($user->memo_nickname);
}
```

### 4. 배치 작업

```php
// 여러 메모 한번에 설정
$user->setMemos([
    'bio' => 'Laravel Developer',
    'age' => ['value' => 30, 'type' => MemoType::INTEGER],
    'tags' => ['value' => ['php', 'laravel'], 'type' => MemoType::ARRAY],
]);

// 메모 동기화 (나머지 삭제)
$user->syncMemos([
    'status' => 'active',
    'verified' => true,
]);

// 모든 메모 삭제
$user->clearMemos();
```

## 지원하는 타입

```php
use EntitiesMemo\Support\MemoType;

MemoType::STRING    // 문자열
MemoType::INTEGER   // 정수
MemoType::FLOAT     // 실수
MemoType::BOOLEAN   // 불린
MemoType::ARRAY     // 배열
MemoType::JSON      // JSON
MemoType::TEXT      // 긴 텍스트
MemoType::DATE      // 날짜
MemoType::DATETIME  // 날짜시간
```

## 고급 사용법

### 검색 및 필터링

```php
// 메모 값으로 모델 검색
$premiumUsers = User::whereMemo('premium', true)->get();

// LIKE 검색
$developers = User::whereMemoLike('bio', '%developer%')->get();

// IN 검색
$activeUsers = User::whereMemoIn('status', ['active', 'verified'])->get();

// 특정 메모를 가진 모델
$users = User::hasMemoKey('nickname')->get();

// 특정 타입의 메모를 가진 모델
$users = User::whereMemoType('age', MemoType::INTEGER)->get();
```

### MemoCollection 활용

```php
$memos = $user->getMemos();

// 키-값 배열로 변환
$array = $memos->toKeyValue();
// ['nickname' => 'CodeMaster', 'level' => 42, ...]

// 타입별 그룹화
$grouped = $memos->groupByType();

// 특정 타입만 필터
$integers = $memos->ofType(MemoType::INTEGER);

// 값으로 검색
$results = $memos->search('developer');

// 특정 키만 선택
$selected = $memos->byKeys(['nickname', 'level']);

// 정렬된 메모
$sorted = $memos->sorted();
```

### MemoService 사용

```php
use EntitiesMemo\Services\MemoService;

$memoService = app(MemoService::class);

// 타입 검증 포함 생성
$memoService->createMemo(
    $user,
    'age',
    25,
    MemoType::INTEGER,
    ['meta' => ['verified' => true]]
);

// 배치 생성 (트랜잭션)
$memoService->createManyMemos($user, [
    'setting1' => ['value' => 'value1', 'type' => MemoType::STRING],
    'setting2' => ['value' => 42, 'type' => MemoType::INTEGER],
]);

// 타입 변환
$memo = $user->memos()->where('key', 'score')->first();
$memoService->convertMemoType($memo, MemoType::FLOAT);

// 전역 검색
$results = $memoService->searchMemos('premium', [MemoType::BOOLEAN]);

// 통계
$stats = $memoService->getStatistics($user);
// ['total' => 10, 'by_type' => [...], 'public' => 8, 'private' => 2]

// 메모 복제
$memoService->duplicateMemos($sourceUser, $targetUser);
$memoService->duplicateMemos($sourceUser, $targetUser, ['nickname', 'bio']);

// 메모 병합
$memoService->mergeMemos($targetUser, [$user1, $user2], $overwrite = true);
```

## 성능 최적화

### N+1 쿼리 방지

```php
// ❌ 나쁜 예 (N+1 쿼리)
$users = User::all();
foreach ($users as $user) {
    echo $user->getMemo('nickname'); // 각 유저마다 쿼리
}

// ✅ 좋은 예 (Eager Loading)
$users = User::with('memos')->get();
foreach ($users as $user) {
    echo $user->getMemo('nickname'); // 추가 쿼리 없음
}
```

### 특정 메모만 로드

```php
$users = User::with(['memos' => function ($query) {
    $query->whereIn('key', ['nickname', 'level', 'status']);
}])->get();
```

### 자동 Eager Loading (설정)

```php
// config/entities-memo.php
'eager_load' => true, // 모델 조회 시 자동으로 memos 로드
```

## 메타데이터 활용

```php
// 메모에 메타데이터 추가
$user->setMemo('preferences', [
    'theme' => 'dark',
    'language' => 'ko'
], MemoType::JSON, [
    'updated_by' => auth()->id(),
    'source' => 'web',
    'version' => '1.0'
]);

// 메타데이터 조회
$memo = $user->memos()->where('key', 'preferences')->first();
$updatedBy = $memo->meta['updated_by'];
```

## 접근 제어

```php
// config/entities-memo.php에서 활성화
'enable_permissions' => true,

// 권한 설정
$user->setMemo('salary', 50000, MemoType::INTEGER, [
    'is_public' => false,
    'permissions' => [
        'read' => ['admin', 'hr'],
        'write' => ['admin'],
    ],
]);

// 공개 메모만 조회
$publicMemos = $user->getMemos()->onlyPublic();
```

## 정렬 및 우선순위

```php
// sort_order 지정
$user->setMemo('priority1', 'value', MemoType::STRING, ['sort_order' => 1]);
$user->setMemo('priority2', 'value', MemoType::STRING, ['sort_order' => 2]);

// 정렬된 메모 조회
$sortedMemos = $user->memos()->orderBy('sort_order')->get();
```

## Laravel Orchid 통합

이 패키지는 Laravel Orchid 관리자 패널과 완벽하게 통합됩니다. 상세한 가이드는 [ORCHID.md](ORCHID.md)를 참조하세요.

### 빠른 시작

```php
use EntitiesMemo\Orchid\MemoField;
use EntitiesMemo\Support\MemoType;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;

class ProductEditScreen extends Screen
{
    public function layout(): array
    {
        return [
            Layout::rows([
                // 일반 필드
                Input::make('product.name')->title('상품명'),

                // 메모 필드
                MemoField::make('color', '색상'),
                MemoField::make('weight', '무게 (g)', MemoType::INTEGER),
                MemoField::make('featured', '추천 상품', MemoType::BOOLEAN),
            ]),
        ];
    }

    public function save(Product $product, Request $request)
    {
        $product->fill($request->get('product'))->save();

        // 메모 저장
        $memos = $request->get('memos', []);
        foreach ($memos as $key => $value) {
            if (!is_null($value)) {
                $product->setMemo($key, $value);
            }
        }
    }
}
```

### 메모 레이아웃

```php
use EntitiesMemo\Orchid\MemoLayout;

class ProductMemoLayout extends MemoLayout
{
    protected function memoFields(): array
    {
        return [
            ['key' => 'color', 'title' => '색상'],
            ['key' => 'weight', 'title' => '무게', 'type' => MemoType::INTEGER],
            ['key' => 'featured', 'title' => '추천', 'type' => MemoType::BOOLEAN],
        ];
    }
}

// Screen에서 사용
class ProductScreen extends Screen
{
    public function layout(): array
    {
        return [ProductMemoLayout::class];
    }
}
```

### 헬퍼 Trait 사용

```php
use EntitiesMemo\Orchid\Concerns\SavesMemos;

class ProductEditScreen extends Screen
{
    use SavesMemos;

    public function save(Product $product, Request $request)
    {
        $product->fill($request->get('product'))->save();

        // Trait의 saveMemos 메소드 사용 (자동 타입 매핑)
        $this->saveMemos($product, $request->get('memos', []));
    }
}
```

더 많은 Orchid 통합 예시와 고급 사용법은 [ORCHID.md](ORCHID.md) 문서를 참조하세요.

## 설정

`config/entities-memo.php` 파일에서 다양한 설정을 조정할 수 있습니다:

```php
return [
    // 테이블명
    'table_name' => 'entity_memos',

    // 검색 최적화
    'searchable' => [
        'enabled' => true,
        'max_length' => 255,
    ],

    // 캐싱 (선택사항)
    'cache' => [
        'enabled' => false,
        'ttl' => 3600,
    ],

    // 성능
    'eager_load' => false,
    'chunk_size' => 100,

    // 접근 제어
    'enable_permissions' => false,

    // Soft Deletes
    'soft_deletes' => true,
];
```

## 마이그레이션 예시

기존 테이블의 컬럼을 메모로 이전하는 예시:

```php
use Illuminate\Support\Facades\Artisan;

Artisan::command('memo:migrate-columns', function () {
    User::chunk(100, function ($users) {
        foreach ($users as $user) {
            if ($user->nickname) {
                $user->setMemo('nickname', $user->nickname);
            }
            if ($user->bio) {
                $user->setMemo('bio', $user->bio, MemoType::TEXT);
            }
            // ... 더 많은 컬럼
        }
    });

    $this->info('Migration completed!');
});
```

## 테스트

```bash
composer test
```

## 라이선스

MIT 라이선스입니다. 자세한 내용은 [License File](LICENSE.md)을 참조하세요.

## 기여

기여는 환영합니다! PR을 보내주세요.

## 크레딧

- [Your Name](https://github.com/yourusername)
- [All Contributors](../../contributors)

## 보안 취약점

보안 취약점을 발견하시면 이메일로 연락주세요.

## 지원

- [이슈 트래커](https://github.com/amuzcorp/entities-memo/issues)
- [문서](https://github.com/amuzcorp/entities-memo/wiki)
