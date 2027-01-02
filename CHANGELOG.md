# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.1] - 2027-01-02

### Fixed
- Restored discussion list pagination with Pagify: Flarum 2's server-side preload sends `page[total]=0`, which left the embedded list without `meta.page.total` so the pager only showed one page. Discussion-list requests now return the total while Pagify's list pager is enabled.

## [1.1.0] - 2027-01-01

### Changed
- Ported to Flarum 2.0+: replaced the legacy discussion query listeners with a native Flarum 2 search filter/mutator.
- Updated admin and forum frontend assets for Flarum 2.
- Requires Flarum 2.0+ and PHP 8.1+.

## [1.0.0] - 2025-10-20

### Added
- Initial release
- Keyword-based post filtering on homepage
- Configurable keyword list and quantity limit
- Admin panel settings interface
- Dual-layer filtering mechanism (SQL + Data processing)
- Chinese and English language support
- Automatic post count compensation
- Flarum 1.8+ compatibility

### Features
- Smart keyword matching with comma separation
- Flexible limit range (1-50 posts)
- Performance-optimized database queries
- Non-intrusive design (only affects homepage)

## [Unreleased]

### Planned
- Per-keyword individual limits
- Time-based filtering rules
- User role exemptions
- Statistics dashboard
- More language translations
