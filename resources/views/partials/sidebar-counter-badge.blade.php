<div class="sidebar-counter-wrapper">
    <span class="nk-menu-badge {{ $counterConfig['badge_class'] ?? '' }} {{ ($count ?? 0) === 0 ? 'count-zero' : 'count-positive' }}">{{ $count ?? 0 }}</span>
</div>
