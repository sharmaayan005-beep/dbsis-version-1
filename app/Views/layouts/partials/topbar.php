<header class="erp-topbar">
    <div class="erp-topbar-left">
        <button class="erp-menu-toggle" id="menuToggle" type="button" aria-label="Open navigation menu" aria-controls="erpSidebar" aria-expanded="false">
            <?= erpIcon('menu', 18) ?>
        </button>

        <nav class="erp-breadcrumbs" aria-label="Breadcrumb">
            <?php foreach ($breadcrumbs as $idx => $crumb): ?>
                <?php if ($idx > 0): ?><span aria-hidden="true">/</span><?php endif; ?>
                <?php if (!empty($crumb['url'])): ?>
                    <a href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a>
                <?php else: ?>
                    <span class="erp-crumb-current"><?= e($crumb['label']) ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="erp-top-right">
        <div class="erp-nav-search-wrap" id="erpNavSearchWrap">
            <button type="button" class="erp-top-icon-btn erp-mobile-search-btn" id="mobileSearchToggle" aria-label="Open quick navigation search" aria-expanded="false" title="Quick search (Ctrl+K)">
                <?= erpIcon('search', 16) ?>
            </button>

            <div class="erp-nav-search-box" id="erpNavSearchBox">
                <span class="erp-nav-search-icon" aria-hidden="true"><?= erpIcon('search', 14) ?></span>
                <input type="search" id="erpNavSearchInput" class="erp-nav-search-input" placeholder="<?= $isStudent ? 'Quick jump...' : 'Jump to module...' ?>" autocomplete="off" aria-label="Quick jump to module" aria-autocomplete="list" aria-controls="erpNavSearchResults" aria-expanded="false">
                <kbd class="erp-nav-kbd" aria-hidden="true">Ctrl K</kbd>
            </div>

            <div class="erp-nav-dropdown erp-nav-search-results" id="erpNavSearchResults" role="listbox" aria-label="Matching modules" hidden></div>
        </div>

        <button type="button" class="erp-theme-toggle" id="themeToggleBtn" aria-pressed="false" aria-label="Switch to Dark theme" title="Switch to Dark theme">
            <span class="erp-theme-icon-sun" aria-hidden="true"><?= erpIcon('sun', 15) ?></span>
            <span class="erp-theme-icon-moon" aria-hidden="true"><?= erpIcon('moon', 15) ?></span>
            <span class="erp-theme-label" id="themeToggleLabel">Dark</span>
        </button>

        <div class="erp-top-dropdown-wrap" id="notifMenuWrap">
            <button type="button" class="erp-top-icon-btn" id="notifMenuToggle" aria-haspopup="true" aria-expanded="false" aria-controls="notifMenuPanel" title="Notifications">
                <?= erpIcon('bell', 16) ?>
                <?php if ($unreadNotificationsCount > 0): ?>
                    <span class="erp-notif-badge"><?= $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount ?></span>
                <?php endif; ?>
            </button>

            <div class="erp-nav-dropdown erp-notif-panel" id="notifMenuPanel" role="region" aria-label="Recent notifications" hidden>
                <div class="erp-dropdown-head">
                    <strong>Notifications <?= $unreadNotificationsCount > 0 ? '(' . $unreadNotificationsCount . ')' : '' ?></strong>
                    <?php if ($unreadNotificationsCount > 0): ?>
                        <form method="POST" action="<?= site_url('notifications') ?>" style="margin:0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="mark_all">
                            <button type="submit" class="erp-dropdown-link-btn">Mark all read</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="erp-notif-list">
                    <?php if ($recentNavbarNotifications): ?>
                        <?php foreach ($recentNavbarNotifications as $navNotif): ?>
                            <?php
                                $nRead = (int)$navNotif['is_read'] === 1;
                                $rawLink = ltrim((string)($navNotif['link_url'] ?? ''), '/');
                                if ($isStudent && str_starts_with($rawLink, 'notices')) {
                                    $rawLink = 'student/notices';
                                }
                                $nHref = $rawLink !== '' ? $mapCi4Url($rawLink) : site_url('notifications');
                            ?>
                            <a href="<?= e($nHref) ?>" class="erp-notif-item <?= $nRead ? '' : 'unread' ?>">
                                <div class="erp-notif-item-top">
                                    <span class="erp-badge erp-badge-muted"><?= e($navNotif['category']) ?></span>
                                    <small><?= e(date('d M, H:i', strtotime($navNotif['created_at']))) ?></small>
                                </div>
                                <div class="erp-notif-item-title"><?= e($navNotif['title']) ?></div>
                                <div class="erp-notif-item-msg"><?= e($navNotif['message']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="erp-notif-empty">All caught up — no recent notifications.</div>
                    <?php endif; ?>
                </div>

                <a href="<?= site_url('notifications') ?>" class="erp-dropdown-foot">View all notifications →</a>
            </div>
        </div>

        <a href="<?= site_url('profile') ?>"
           class="erp-top-icon-btn <?= $isNavPrefix('profile') ? 'active' : '' ?>"
           aria-label="My Profile &amp; Personal Details"
           title="My Profile &amp; Personal Details">
            <?= erpIcon('user', 16) ?>
        </a>

        <div class="erp-top-dropdown-wrap" id="userMenuWrap">
            <button type="button" class="erp-user erp-user-btn" id="userMenuToggle" aria-haspopup="menu" aria-expanded="false" aria-controls="userMenuPanel">
                <span class="erp-avatar" aria-hidden="true"><?= e($adminInitial) ?></span>
                <span class="erp-user-info">
                    <strong><?= e($adminName) ?></strong>
                    <small><?= e($roleLabel) ?></small>
                </span>
                <span class="erp-user-caret" aria-hidden="true"><?= erpIcon('chevron-down', 14) ?></span>
            </button>

            <div class="erp-nav-dropdown erp-user-panel" id="userMenuPanel" role="menu" aria-label="Account menu" hidden>
                <div class="erp-user-panel-header">
                    <strong><?= e($adminName) ?></strong>
                    <?php if ($adminEmail !== ''): ?><small><?= e($adminEmail) ?></small><?php endif; ?>
                    <span class="erp-badge erp-badge-role" style="margin-top:6px;"><?= e($roleLabel) ?></span>
                </div>

                <div class="erp-user-panel-links">
                    <a href="<?= site_url($isStudent ? 'student' : '/') ?>" class="erp-dropdown-item" role="menuitem">
                        <?= erpIcon('dashboard', 14) ?>
                        <span><?= $isStudent ? 'Student Portal' : 'Dashboard' ?></span>
                    </a>
                    <a href="<?= site_url('profile') ?>" class="erp-dropdown-item" role="menuitem">
                        <?= erpIcon('user', 14) ?>
                        <span>My Profile</span>
                    </a>
                    <a href="<?= site_url('notifications') ?>" class="erp-dropdown-item" role="menuitem">
                        <?= erpIcon('bell', 14) ?>
                        <span>Notifications<?= $unreadNotificationsCount > 0 ? ' (' . $unreadNotificationsCount . ')' : '' ?></span>
                    </a>
                    <?php if (has_permission('reports.view')): ?>
                        <a href="<?= site_url('reports') ?>" class="erp-dropdown-item" role="menuitem">
                            <?= erpIcon('bar-chart', 14) ?>
                            <span>Executive Reports</span>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="erp-user-panel-foot">
                    <form action="<?= site_url('logout') ?>" method="POST" data-confirm="Are you sure you want to sign out of your DBSIS session?" data-confirm-title="Sign Out" data-confirm-btn="Sign Out" style="margin:0;">
                        <?= csrf_field() ?>
                        <button type="submit" class="erp-dropdown-item erp-dropdown-danger" role="menuitem">
                            <?= erpIcon('log-out', 14) ?>
                            <span>Sign Out</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
