# Changelog

All notable changes to `laravel-entities-memo` will be documented in this file.

## 1.0.0 - 2024-01-01

### Added
- Initial release
- Polymorphic memo system for Laravel Eloquent models
- 9 data types support (string, integer, float, boolean, array, json, text, date, datetime)
- `HasMemos` trait for easy integration
- `MemoType` enum for type safety
- `MemoCollection` for advanced memo manipulation
- `MemoService` for business logic operations
- `TypeCaster` for type conversion
- Searchable value optimization for fast queries
- Laravel Orchid integration with helper classes:
  - `MemoField` - Field helper for Orchid screens
  - `MemoLayout` - Abstract layout for memo fields
  - `SavesMemos` trait - Automatic memo saving in Orchid screens
  - Example screens and layouts
- Comprehensive test coverage (Feature + Unit tests)
- Full documentation (README, EXAMPLES, ORCHID guide)
- Magic properties support (`$model->memo_key`)
- Query scopes for filtering (whereMemo, whereMemoLike, whereMemoIn)
- Batch operations (setMemos, syncMemos, clearMemos)
- Memo duplication and merging
- Meta data support
- Access control (public/private memos, permissions)
- Soft deletes support
- Migration and service provider

### Features
- ✅ Type-safe dynamic attributes
- ✅ Performance optimized with eager loading and indexes
- ✅ Powerful search capabilities
- ✅ N+1 query prevention
- ✅ Transaction support for batch operations
- ✅ Extensible type system
- ✅ Full Laravel Orchid integration
