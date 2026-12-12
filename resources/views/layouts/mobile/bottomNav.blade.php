<style>
    /* App Bottom Menu Base */
    .appBottomMenu {
        height: 58px;
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        display: grid !important;
        grid-template-columns: repeat(5, 1fr);
        align-items: center;
        z-index: 999;
        background: #ffffff !important;
        border-top: 1px solid #f1f5f9 !important;
        box-shadow: 0 -4px 16px rgba(0,0,0,0.04) !important;
    }

    /* Items Layout */
    .appBottomMenu .item {
        width: 100% !important;
        height: 58px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.1s ease-in-out;
        -webkit-tap-highlight-color: transparent;
        margin: 0 !important;
        text-decoration: none;
    }
    .appBottomMenu .item:active {
        transform: scale(0.92);
        background-color: rgba(0,0,0,0.03);
    }

    .appBottomMenu .item .col {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        line-height: 1.2;
    }

    /* Icon & Label Styles */
    .appBottomMenu .item ion-icon {
        font-size: 22px;
        margin-bottom: 3px;
        color: #64748b !important;
        transition: color 0.3s;
    }
    .appBottomMenu .item strong {
        display: block;
        font-size: 9.5px;
        font-weight: 500;
        color: #64748b !important;
        transition: color 0.3s;
        white-space: nowrap;
    }

    /* Active State */
    .appBottomMenu .item.active ion-icon, 
    .appBottomMenu .item.active strong {
        color: {{ $t['primary'] ?? '#2d5a4c' }} !important;
        font-weight: 700 !important;
    }

    /* Center Action Button (Fingerprint) */
    .appBottomMenu .item .action-button.large {
        width: 50px !important;
        height: 50px !important;
        margin-top: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        border-radius: 50% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: {{ $t['primary'] ?? '#C2185B' }} !important;
        box-shadow: 0 4px 14px {{ ($t['primary'] ?? '#C2185B') }}55 !important;
        position: relative !important;
        top: -8px !important;
        transition: transform 0.1s ease-in-out, box-shadow 0.2s !important;
    }
    .appBottomMenu .item .action-button.large ion-icon {
        color: #ffffff !important;
        font-size: 26px !important;
        margin-bottom: 0 !important;
    }
    .appBottomMenu .item:active .action-button.large {
        transform: scale(0.9) !important;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2) !important;
    }

    /* Reset potential safe-area-inset conflict from style.css */
    .appBottomMenu {
        padding-bottom: 0 !important;
    }
</style>
<div class="appBottomMenu">
    <a href="{{ route('mobile.dashboard') }}" class="item {{ request()->routeIs('mobile.dashboard') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="home-outline"></ion-icon>
            <strong>Home</strong>
        </div>
    </a>
    <a href="{{ route('mobile.slip') }}" class="item {{ request()->routeIs('mobile.slip') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="document-text-outline" role="img" class="md hydrated" aria-label="document text outline"></ion-icon>
            <strong>Slip &amp; Poin</strong>
        </div>
    </a>

    <a href="{{ route('mobile.presensi') }}" class="item {{ request()->routeIs('mobile.presensi') ? 'active' : '' }}">
        <div class="col">
            <div class="action-button large">
                <ion-icon name="finger-print-outline"></ion-icon>
            </div>
        </div>
    </a>
    <a href="{{ route('mobile.izin') }}" class="item {{ request()->routeIs('mobile.izin') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="calendar-outline"></ion-icon>
            <strong>Ajuan Izin</strong>
        </div>
    </a>
    <a href="{{ route('mobile.profil') }}" class="item {{ request()->routeIs('mobile.profil') ? 'active' : '' }}">
        <div class="col">
            <ion-icon name="person-outline"></ion-icon>
            <strong>Profil</strong>
        </div>
    </a>
</div>
<!-- * App Bottom Menu -->
