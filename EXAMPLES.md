# Laravel Entities Memo - 사용 예시

## 목차

1. [기본 사용법](#기본-사용법)
2. [실전 시나리오](#실전-시나리오)
3. [고급 패턴](#고급-패턴)
4. [성능 최적화](#성능-최적화)

## 기본 사용법

### 단순 키-값 저장

```php
$user = User::find(1);

// 문자열
$user->setMemo('nickname', 'CodeMaster');

// 숫자
$user->setMemo('level', 42, MemoType::INTEGER);
$user->setMemo('score', 95.5, MemoType::FLOAT);

// 불린
$user->setMemo('verified', true, MemoType::BOOLEAN);

// 배열
$user->setMemo('tags', ['php', 'laravel', 'vue'], MemoType::ARRAY);

// JSON
$user->setMemo('settings', [
    'theme' => 'dark',
    'notifications' => true,
    'language' => 'ko'
], MemoType::JSON);
```

## 실전 시나리오

### 1. 사용자 프로필 확장

```php
class User extends Model
{
    use HasMemos;
}

// 프로필 정보 저장
$user->setMemos([
    'bio' => ['value' => '라라벨 개발자입니다.', 'type' => MemoType::TEXT],
    'birth_year' => ['value' => 1990, 'type' => MemoType::INTEGER],
    'website' => 'https://example.com',
    'social_links' => ['value' => [
        'github' => 'username',
        'twitter' => '@username'
    ], 'type' => MemoType::JSON],
    'skills' => ['value' => ['PHP', 'Laravel', 'Vue.js'], 'type' => MemoType::ARRAY],
]);

// 프로필 조회
$bio = $user->getMemo('bio');
$age = date('Y') - $user->getMemo('birth_year');
$skills = $user->getMemo('skills', []);
```

### 2. 제품 메타데이터

```php
class Product extends Model
{
    use HasMemos;
}

$product = Product::find(1);

// 제품 속성 저장
$product->setMemos([
    'color' => 'Red',
    'size' => ['value' => ['S', 'M', 'L', 'XL'], 'type' => MemoType::ARRAY],
    'material' => 'Cotton',
    'weight' => ['value' => 250, 'type' => MemoType::INTEGER],
    'dimensions' => ['value' => [
        'width' => 30,
        'height' => 40,
        'depth' => 10
    ], 'type' => MemoType::JSON],
    'in_stock' => ['value' => true, 'type' => MemoType::BOOLEAN],
    'release_date' => ['value' => '2024-01-15', 'type' => MemoType::DATE],
]);

// 검색: 빨간색 제품 찾기
$redProducts = Product::whereMemo('color', 'Red')->get();

// 검색: 재고 있는 제품
$availableProducts = Product::whereMemo('in_stock', true)->get();
```

### 3. 주문 메타정보

```php
class Order extends Model
{
    use HasMemos;
}

$order = Order::find(1);

// 주문 메타정보
$order->setMemos([
    'gift_message' => ['value' => '생일 축하합니다!', 'type' => MemoType::TEXT],
    'gift_wrap' => ['value' => true, 'type' => MemoType::BOOLEAN],
    'delivery_instructions' => '문 앞에 놓아주세요',
    'payment_method' => 'credit_card',
    'tracking_number' => 'ABC123456789',
    'estimated_delivery' => ['value' => '2024-01-20', 'type' => MemoType::DATE],
    'customer_notes' => ['value' => [
        'allergies' => '없음',
        'special_request' => '빠른 배송 부탁드립니다'
    ], 'type' => MemoType::JSON],
]);
```

### 4. 게시글 설정

```php
class Post extends Model
{
    use HasMemos;
}

$post = Post::find(1);

// SEO 및 메타데이터
$post->setMemos([
    'meta_title' => '라라벨 완벽 가이드',
    'meta_description' => ['value' => '라라벨로 웹 애플리케이션을 만드는 방법', 'type' => MemoType::TEXT],
    'meta_keywords' => ['value' => ['laravel', 'php', 'web', 'tutorial'], 'type' => MemoType::ARRAY],
    'og_image' => 'https://example.com/images/post.jpg',
    'views_count' => ['value' => 1523, 'type' => MemoType::INTEGER],
    'featured' => ['value' => true, 'type' => MemoType::BOOLEAN],
    'reading_time' => ['value' => 15, 'type' => MemoType::INTEGER], // 분
]);

// 인기 게시글 검색
$popularPosts = Post::query()
    ->whereHas('memos', function ($q) {
        $q->where('key', 'views_count')
          ->whereRaw('CAST(value AS UNSIGNED) > ?', [1000]);
    })->get();
```

## 고급 패턴

### 1. 기능 플래그 (Feature Flags)

```php
class Application extends Model
{
    use HasMemos;

    public function isFeatureEnabled(string $feature): bool
    {
        return $this->getMemo("feature_{$feature}", false);
    }

    public function enableFeature(string $feature): void
    {
        $this->setMemo("feature_{$feature}", true, MemoType::BOOLEAN);
    }

    public function disableFeature(string $feature): void
    {
        $this->setMemo("feature_{$feature}", false, MemoType::BOOLEAN);
    }
}

// 사용
$app = Application::first();
$app->enableFeature('dark_mode');
$app->enableFeature('beta_features');

if ($app->isFeatureEnabled('dark_mode')) {
    // 다크 모드 활성화
}
```

### 2. 사용자 환경설정

```php
class UserPreferences
{
    public function __construct(private User $user) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->user->getMemo("pref_{$key}", $default);
    }

    public function set(string $key, mixed $value): void
    {
        $type = $this->inferType($value);
        $this->user->setMemo("pref_{$key}", $value, $type);
    }

    public function all(): array
    {
        return $this->user->getMemos()
            ->filter(fn($memo) => str_starts_with($memo->key, 'pref_'))
            ->mapWithKeys(fn($memo) => [
                str_replace('pref_', '', $memo->key) => $memo->casted_value
            ])
            ->toArray();
    }

    private function inferType(mixed $value): MemoType
    {
        return app(TypeCaster::class)->inferType($value);
    }
}

// 사용
$prefs = new UserPreferences($user);
$prefs->set('theme', 'dark');
$prefs->set('language', 'ko');
$prefs->set('notifications_enabled', true);

$theme = $prefs->get('theme');
$allPrefs = $prefs->all();
```

### 3. A/B 테스팅

```php
class ABTest
{
    public static function assignVariant(User $user, string $testName): string
    {
        $variant = $user->getMemo("ab_test_{$testName}");

        if (!$variant) {
            // 50/50 분할
            $variant = rand(0, 1) === 0 ? 'A' : 'B';
            $user->setMemo("ab_test_{$testName}", $variant, MemoType::STRING, [
                'assigned_at' => now()->toDateTimeString(),
                'test_name' => $testName,
            ]);
        }

        return $variant;
    }

    public static function getUsersInVariant(string $testName, string $variant): Collection
    {
        return User::whereMemo("ab_test_{$testName}", $variant)->get();
    }
}

// 사용
$variant = ABTest::assignVariant($user, 'checkout_flow_v2');

if ($variant === 'A') {
    // 기존 체크아웃
} else {
    // 새로운 체크아웃
}
```

### 4. 권한 및 역할 확장

```php
class Permission extends Model
{
    use HasMemos;

    public function grantAbility(string $ability, array $resources = []): void
    {
        $this->setMemo("ability_{$ability}", $resources, MemoType::JSON);
    }

    public function revokeAbility(string $ability): void
    {
        $this->deleteMemo("ability_{$ability}");
    }

    public function hasAbility(string $ability, ?string $resource = null): bool
    {
        $resources = $this->getMemo("ability_{$ability}");

        if (is_null($resources)) {
            return false;
        }

        if (is_null($resource)) {
            return true;
        }

        return in_array($resource, $resources);
    }
}

// 사용
$permission = Permission::find(1);
$permission->grantAbility('manage_posts', ['create', 'update', 'delete']);
$permission->grantAbility('view_analytics', ['dashboard', 'reports']);

if ($permission->hasAbility('manage_posts', 'delete')) {
    // 게시글 삭제 가능
}
```

### 5. 임시 데이터 저장소

```php
trait HasTemporaryData
{
    public function setTempData(string $key, mixed $value, int $ttlMinutes = 60): void
    {
        $expiresAt = now()->addMinutes($ttlMinutes);

        $this->setMemo("temp_{$key}", $value, MemoType::JSON, [
            'expires_at' => $expiresAt->toDateTimeString(),
            'is_temporary' => true,
        ]);
    }

    public function getTempData(string $key, mixed $default = null): mixed
    {
        $memo = $this->memos()->where('key', "temp_{$key}")->first();

        if (!$memo) {
            return $default;
        }

        $expiresAt = Carbon::parse($memo->meta['expires_at'] ?? null);

        if ($expiresAt->isPast()) {
            $this->deleteMemo("temp_{$key}");
            return $default;
        }

        return $memo->casted_value;
    }

    public function clearExpiredTempData(): void
    {
        $this->memos()
            ->where('key', 'like', 'temp_%')
            ->get()
            ->each(function ($memo) {
                $expiresAt = Carbon::parse($memo->meta['expires_at'] ?? null);
                if ($expiresAt->isPast()) {
                    $memo->delete();
                }
            });
    }
}

// 사용
class Session extends Model
{
    use HasMemos, HasTemporaryData;
}

$session = Session::find(1);
$session->setTempData('cart_items', ['item1', 'item2'], 120); // 2시간
$items = $session->getTempData('cart_items', []);
```

## 성능 최적화

### 1. Eager Loading

```php
// ❌ N+1 쿼리 문제
$users = User::all();
foreach ($users as $user) {
    echo $user->getMemo('nickname');
}

// ✅ Eager Loading으로 해결
$users = User::with('memos')->get();
foreach ($users as $user) {
    echo $user->getMemo('nickname');
}

// ✅ 특정 메모만 로드
$users = User::with(['memos' => function ($query) {
    $query->whereIn('key', ['nickname', 'level', 'status']);
}])->get();
```

### 2. 캐싱

```php
use Illuminate\Support\Facades\Cache;

class CachedMemoRepository
{
    public function get(Model $entity, string $key, mixed $default = null): mixed
    {
        $cacheKey = $this->getCacheKey($entity, $key);

        return Cache::remember($cacheKey, 3600, function () use ($entity, $key, $default) {
            return $entity->getMemo($key, $default);
        });
    }

    public function set(Model $entity, string $key, mixed $value, MemoType $type = MemoType::STRING): void
    {
        $entity->setMemo($key, $value, $type);

        $cacheKey = $this->getCacheKey($entity, $key);
        Cache::forget($cacheKey);
    }

    private function getCacheKey(Model $entity, string $key): string
    {
        return sprintf(
            'memo:%s:%s:%s',
            $entity->getMorphClass(),
            $entity->getKey(),
            $key
        );
    }
}
```

### 3. 배치 처리

```php
// 여러 엔티티의 메모를 한번에 업데이트
DB::transaction(function () use ($users) {
    foreach ($users as $user) {
        $user->setMemo('processed_at', now(), MemoType::DATETIME);
        $user->setMemo('status', 'completed');
    }
});

// Chunk로 대량 처리
User::chunk(100, function ($users) {
    foreach ($users as $user) {
        $user->setMemo('migrated', true, MemoType::BOOLEAN);
    }
});
```

### 4. 인덱스 활용

```php
// searchable_value 인덱스를 활용한 빠른 검색
$users = User::query()
    ->whereHas('memos', function ($q) use ($searchTerm) {
        $q->where('key', 'bio')
          ->where('searchable_value', 'like', "%{$searchTerm}%");
    })
    ->get();

// 복합 인덱스 활용
$memos = EntityMemo::query()
    ->where('memoable_type', User::class)
    ->where('memoable_id', $userId)
    ->where('type', MemoType::INTEGER->value)
    ->get();
```

## 마이그레이션 스크립트

### 기존 컬럼을 메모로 마이그레이션

```php
Artisan::command('migrate:columns-to-memos', function () {
    $this->info('Starting migration...');

    DB::transaction(function () {
        User::chunk(100, function ($users) {
            foreach ($users as $user) {
                // 기존 컬럼을 메모로 이전
                if (!empty($user->nickname)) {
                    $user->setMemo('nickname', $user->nickname);
                }

                if (!empty($user->bio)) {
                    $user->setMemo('bio', $user->bio, MemoType::TEXT);
                }

                if (!is_null($user->birth_year)) {
                    $user->setMemo('birth_year', $user->birth_year, MemoType::INTEGER);
                }

                $this->info("Migrated user {$user->id}");
            }
        });
    });

    $this->info('Migration completed!');
});
```

이제 `php artisan migrate:columns-to-memos` 명령어로 실행할 수 있습니다.
