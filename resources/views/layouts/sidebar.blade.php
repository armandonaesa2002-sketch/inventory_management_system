<div class="mobile-sidebar-toggle">
    <button
        type="button"
        id="mobileSidebarToggle"
        aria-label="Open sidebar">
        ☰
    </button>
</div>

<aside class="sidebar" id="sidebar">

    <div class="sidebar-header">

        <div class="sidebar-logo">
            INVENTORY
        </div>

        <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
            aria-label="Toggle sidebar">
            ☰
        </button>

    </div>

    <nav class="sidebar-nav">

        <a href="{{ route('inventory.display_index') }}"
            class="sidebar-link {{ request()->routeIs('inventory.display_index') ? 'active' : '' }}">
            <span class="sidebar-icon">⌂</span>
            <span class="sidebar-text">Dashboard</span>
        </a>

        <a href="{{ route('inventory.ink_stock') }}"
            class="sidebar-link {{ request()->routeIs('inventory.ink_stock') ? 'active' : '' }}">
            <span class="sidebar-icon">▣</span>
            <span class="sidebar-text">Ink Stock</span>
        </a>

        <a href="{{ route('inventory.settings') }}"
            class="sidebar-link {{ request()->routeIs('inventory.settings') ? 'active' : '' }}">
            <span class="sidebar-icon">⚒</span>
            <span class="sidebar-text">Settings</span>
        </a>

    </nav>

    <a href="{{ route('logout') }}"
        class="sidebar-link sidebar-logout"
        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
        <span class="sidebar-icon">⏻</span>
        <span class="sidebar-text">Logout</span>
    </a>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
        @csrf
    </form>

</aside>