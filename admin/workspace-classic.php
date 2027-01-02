<?php

declare(strict_types=1);

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

// XOOPS 2.7 has no shared administration. This object has the methods that the pages call and prints them as before.
return new class () {
    public function modern(): bool
    {
        return false;
    }

    /** @param list<array{label: string, url: string, icon?: string, primary?: bool}> $actions */
    public function header(array $actions = [], bool $form = false, ?string $active = null): void
    {
        xoops_cp_header();
    }

    /** @param \Xmf\Module\Admin $admin */
    public function navigation(object $admin, string $script): void
    {
        $admin->displayNavigation($script);
    }

    public function footer(): void
    {
        xoops_cp_footer();
    }

    public function endpoint(): void
    {
        redirect_header('index.php', 0, '');
    }
};
