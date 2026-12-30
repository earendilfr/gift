<?php

use Slim\App;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

use App\Application\Admin\Categories\Page\AdminCategoriesDisplay;
use App\Application\Admin\Categories\Page\AdminCategoryDisplay;
use App\Application\Admin\Categories\Submit\AdminCategoryCreate;
use App\Application\Admin\Categories\Submit\AdminCategoryUpdate;
use App\Application\Admin\Categories\Submit\AdminCategoryDelete;

use App\Application\Admin\Families\Page\AdminFamiliesDisplay;
use App\Application\Admin\Families\Page\AdminFamilyDisplay;
use App\Application\Admin\Families\Page\AdminFamilyMembersDisplay;
use App\Application\Admin\Families\Submit\AdminFamilyCreate;
use App\Application\Admin\Families\Submit\AdminFamilyUpdate;
use App\Application\Admin\Families\Submit\AdminFamilyDelete;
use App\Application\Admin\Families\Submit\AdminFamilyMemberApprove;
use App\Application\Admin\Families\Submit\AdminFamilyMemberDelete;
use App\Application\Admin\Families\Submit\AdminFamilyMemberReject;
use App\Application\Admin\Families\Submit\AdminFamilyMembersAdd;

use App\Application\Admin\GlobalEvents\Page\AdminGlobalEventsDisplay;
use App\Application\Admin\GlobalEvents\Page\AdminGlobalEventDisplay;
use App\Application\Admin\GlobalEvents\Submit\AdminGlobalEventCreate;
use App\Application\Admin\GlobalEvents\Submit\AdminGlobalEventUpdate;
use App\Application\Admin\GlobalEvents\Submit\AdminGlobalEventDelete;

use App\Application\Admin\Users\Page\AdminUsersDisplay;
use App\Application\Admin\Users\Page\AdminUserDisplay;
use App\Application\Admin\Users\Submit\AdminUserCreate;
use App\Application\Admin\Users\Submit\AdminUserUpdate;
use App\Application\Admin\Users\Submit\AdminUserDelete;
use App\Application\Admin\Users\Submit\AdminUserResetPassword;
use App\Application\Admin\Users\Submit\AdminUserApprove;
use App\Application\Admin\Users\Submit\AdminUserReject;

use App\Application\Authentication\Page\LoginDisplay;
use App\Application\Authentication\Page\LoginResetDisplay;
use App\Application\Authentication\Page\PasswordChangeDisplay;
use App\Application\Authentication\Page\RegisterDisplay;
use App\Application\Authentication\Submit\Login;
use App\Application\Authentication\Submit\LoginReset;
use App\Application\Authentication\Submit\Logout;
use App\Application\Authentication\Submit\PasswordChangeSubmit;
use App\Application\Authentication\Submit\Register;

use App\Application\Home\Page\HomeDisplay;

use App\Application\My\Pafe\MyShopDisplay;
use App\Application\My\Page\MyListDisplay;
use App\Application\My\Page\MyListItemDisplay;
use App\Application\My\Page\MyProfileDisplay;
use App\Application\My\Page\MyEventsDisplay;
use App\Application\My\Page\MyEventDisplay;
use App\Application\My\Submit\MyListItemCreate;
use App\Application\My\Submit\MyListItemUpdate;
use App\Application\My\Submit\MyListItemDelete;
use App\Application\My\Submit\MyProfileUpdate;
use App\Application\My\Submit\MyEventCreate;
use App\Application\My\Submit\MyEventUpdate;
use App\Application\My\Submit\MyEventDelete;

use App\Application\Shop\Page\ShopListDisplay;
use App\Application\Shop\Page\ShopListItemDisplay;
use App\Application\Shop\Submit\ShopRegister;
use App\Application\Shop\Submit\ShopUnregister;
use App\Application\Shop\Submit\ShopSubscribe;
use App\Application\Shop\Submit\ShopUnsubscribe;
use App\Application\Shop\Submit\ShopListItemCreate;
use App\Application\Shop\Submit\ShopListItemUpdate;
use App\Application\Shop\Submit\ShopListItemDelete;
use App\Application\Shop\Submit\ShopListItemReserve;
use App\Application\Shop\Submit\ShopListItemRelease;
use App\Application\Shop\Submit\ShopListItemPurchase;
use App\Application\Shop\Submit\ShopListItemReturn;
use App\Application\Shop\Submit\ShopListItemDuplicateMyself;

use App\Application\Middleware\DB\CategoryExists;
use App\Application\Middleware\DB\EventExists;
use App\Application\Middleware\DB\FamilyExists;
use App\Application\Middleware\DB\ItemExists;
use App\Application\Middleware\DB\UserExists;
use App\Application\Middleware\UserAdmin;
use App\Application\Middleware\UserAuthentified;
use App\Application\Middleware\UserItemOwner;
use App\Application\Middleware\UserPasswordNeeded;
use App\Application\Middleware\UserShoppingAllowed;

return function (App $app) {
    # Login/logout routes
    $app->get("/login", LoginDisplay::class)
        ->setName("login-page");
    $app->post("/login", Login::class)
        ->setName("login-submit");
    $app->get("/register", RegisterDisplay::class)
        ->setName("login-register-page");
    $app->post("/register", Register::class)
        ->setName("login-register-submit");
    $app->get("/reset", LoginResetDisplay::class)
        ->setName("login-reset-page");
    $app->post("/reset", LoginReset::class)
        ->setName("login-reset-submit");
    $app->get("/logout", Logout::class)
        ->setName("logout-submit");

    # All need to be authentified
    $app->group("", function (RouteCollectorProxy $group) {
        # Password needed page
        $group->get("/change-password", PasswordChangeDisplay::class)
              ->setName("password-change-page");
        $group->post("/change-password", PasswordChangeSubmit::class)
              ->setName("password-change-submit");

        # All these page need correct password
        $group->group("", function (RouteCollectorProxy $group) {
            # Home page
            $group->get("/", HomeDisplay::class)
                  ->setName("home-page");

            # Page for the connected user
            $group->group("/my", function (RouteCollectorProxy $group) {
                $group->get("/shop",MyShopDisplay::class)
                      ->setName("my-shop-page");
                $group->get("/profile", MyProfileDisplay::class)
                      ->setName("my-profile-page");
                $group->post("/profile", MyProfileSubmit::class)
                      ->setName("my-profile-submit");
                $group->get("/events", MyEventsDisplay::class)
                      ->setName("my-events-page");
                $group->get("/events/new", MyEventDisplay::class)
                      ->setName("my-event-create-page");
                $group->post("/events/new", MyEventCreate::class)
                      ->setName("my-event-create-submit");
                $group->group("/events/{eid}", function (RouteCollectorProxy $group) {
                    $group->get("", MyEventDisplay::class)
                          ->setName("my-event-edit-page");
                    $group->post("", MyEventUpdate::class)
                          ->setName("my-event-update-submit");
                    $group->post("/delete", MyEventDelete::class)
                          ->setName("my-event-delete-submit");
                })->add(EventExists::class);
            });

            # Page for the shop functions
            $group->group("/shop/{uid}", function (RouteCollectorProxy $group) {
                $group->post("/register", ShopRegister::class)
                      ->setName("shop-register-submit");
                $group->post("/unregister", ShopUnregister::class)
                      ->setName("shop-unregister-submit");
                $group->post("/subscribe", ShopSubscribe::class)
                      ->setName("shop-subscribe-submit");
                $group->post("/unsubscribe", ShopUnsubscribe::class)
                      ->setName("shop-unsubscribe-submit");
                $group->group("", function (RouteCollectorProxy $group) {
                    $group->get("/list", ShopListDisplay::class)
                          ->setName("shop-list-page");
                    $group->get("/list/new", ShopListItemDisplay::class)
                          ->setName("shop-list-item-create-page");
                    $group->post("/list/new", ShopListItemCreate::class)
                          ->setName("shop-list-item-create-submit");
                })->add(UserShoppingAllowed::class);
                $group->group("/list/{iid}", function (RouteCollectorProxy $group) {
                    $group->group("", function (RouteCollectorProxy $group) {
                        $group->get("", ShopListItemDisplay::class)
                              ->setName("shop-list-item-edit-page");
                        $group->post("", ShopListItemUpdate::class)
                              ->setName("shop-list-item-edit-submit");
                        $group->post("/delete", ShopListItemDelete::class)
                              ->setName("shop-list-item-delete-submit");
                    })->add(UserItemOwner::class);
                    $group->post("/reserve", ShopListItemReserve::class)
                          ->setName("shop-list-item-reserve-submit");
                    $group->post("/release", ShopListItemRelease::class)
                          ->setName("shop-list-item-release-submit");
                    $group->post("/purchase", ShopListItemPurchase::class)
                          ->setName("shop-list-item-purchase-submit");
                    $group->post("/return", ShopListItemReturn::class)
                          ->setName("shop-list-item-return-submit");
                    $group->post("/duplicate-myself", ShopListItemDuplicateMyself::class)
                          ->setName("shop-list-item-duplicate-myself-submit");
                })->add(UserShoppingAllowed::class)
                  ->add(ItemExists::class);
            })->add(UserExists::class);

            # Page for the admin functions
            $group->group("/admin", function (RouteCollectorProxy $group) {
                # Admin/users pages/functions
                $group->get("/users", AdminUsersDisplay::class)
                      ->setName("admin-users-page");
                $group->get("/users/new", AdminUserDisplay::class)
                      ->setName("admin-user-create-page");
                $group->post("/users/new", AdminUserCreate::class)
                      ->setName("admin-user-create-submit");
                $group->group("/users/{uid}", function (RouteCollectorProxy $group) {
                    $group->get("", AdminUserDisplay::class)
                          ->setName("admin-user-edit-page");
                    $group->post("", AdminUserUpdate::class)
                          ->setName("admin-user-edit-submit");
                    $group->post("/delete", AdminUserDelete::class)
                          ->setName("admin-user-delete-submit");
                    $group->post("/reset-password", AdminUserResetPassword::class)
                          ->setName("admin-user-reset-submit");
                    $group->post("/approve", AdminUserApprove::class)
                          ->setName("admin-user-approve-submit");
                    $group->post("/reject", AdminUserReject::class)
                          ->setName("admin-user-reject-submit");
                })->add(UserExists::class);

                # Admin/families pages/functions
                $group->get("/families", AdminFamiliesDisplay::class)
                      ->setName("admin-families-page");
                $group->get("/families/new", AdminFamilyDisplay::class)
                      ->setName("admin-family-create-page");
                $group->post("/families/new", AdminFamilyCreate::class)
                      ->setName("admin-family-create-submit");
                $group->group("/families/{fid}", function (RouteCollectorProxy $group) {
                    $group->get("", AdminFamilyDisplay::class)
                          ->setName("admin-family-edit-page");
                    $group->post("", AdminFamilyUpdate::class)
                          ->setName("admin-family-edit-submit");
                    $group->post("/delete", AdminFamilyDelete::class)
                          ->setName("admin-family-delete-submit");
                    $group->get("/members", AdminFamilyMembersDisplay::class)
                          ->setName("admin-family-members-page");
                    $group->post("/members", AdminFamilyMembersAdd::class)
                          ->setName("admin-family-members-add-submit");
                    $group->post("/members/{uid}/delete", AdminFamilyMemberDelete::class)
                          ->setName("admin-family-member-delete-submit");
                    $group->post("/members/{uid}/approve", AdminFamilyMemberApprove::class)
                          ->setName("admin-family-member-approve-submit");
                    $group->post("/members/{uid}/reject", AdminFamilyMemberReject::class)
                          ->setName("admin-family-member-reject-submit");
                })->add(FamilyExists::class);

                # Admin/categories pages/functions
                $group->get("/categories", AdminCategoriesDisplay::class)
                      ->setName("admin-categories-page");
                $group->get("/categories/new", AdminCategoryDisplay::class)
                      ->setName("admin-category-create-page");
                $group->post("/categories", AdminCategoryCreate::class)
                      ->setName("admin-category-create-submit");
                $group->group("/categories/{cid}", function (RouteCollectorProxy $group) {
                    $group->get("", AdminCategoryDisplay::class)
                          ->setName("admin-category-edit-page");
                    $group->post("", AdminCategoryUpdate::class)
                          ->setName("admin-category-edit-submit");
                    $group->post("/delete", AdminCategoryDelete::class)
                          ->setName("admin-category-delete-submit");
                })->add(CategoryExists::class);

                # Admin/GlobalEvents pages/functions
                $group->get("/global-events", AdminGlobalEventsDisplay::class)
                      ->setName("admin-global-events-page");
                $group->get("/global-events/new", AdminGlobalEventDisplay::class)
                      ->setName("admin-global-event-create-page");
                $group->post("/global-events/new", AdminGlobalEventCreate::class)
                      ->setName("admin-global-event-create-submit");
                $group->group("/global-events/{eid}", function (RouteCollectorProxy $group) {
                    $group->get("", AdminGlobalEventDisplay::class)
                          ->setName("admin-global-event-edit-page");
                    $group->post("", AdminGlobalEventUpdate::class)
                          ->setName("admin-global-event-edit-submit");
                    $group->post("/delete", AdminGlobalEventDelete::class)
                          ->setName("admin-global-event-delete-submit");
                })->add(EventExists::class);
            })->add(UserAdmin::class);
        })->add(UserPasswordNeeded::class);
    })->add(UserAuthentified::class);

    # Catch-all
    $app->map(
        ["GET", "POST", "PUT", "DELETE", "MATCH"],
        "/{routes:.+}",
        function ($request, $response) {
            throw new HttpNotFoundException(
                $request,
                "Route '{$request->getUri()->getHost()}{$request->getUri()->getPath()}' not found.",
            );
        },
    );
};
