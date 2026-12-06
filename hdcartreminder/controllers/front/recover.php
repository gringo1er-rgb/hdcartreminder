<?php
/**
 * Front controller for secure abandoned cart recovery and reminder opt-out.
 *
 * Actions:
 *  - recover : restores the customer's cart items without auto-logging in
 *  - optout  : records GDPR reminder opt-out for the given email
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class HdcartreminderRecoverModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();

        $action = (string) Tools::getValue('action', 'recover');

        if ($action === 'optout') {
            $this->handleOptOut();
            return;
        }

        $this->handleRecover();
    }

    protected function handleRecover(): void
    {
        $idCart = (int) Tools::getValue('id_cart', 0);
        $token = (string) Tools::getValue('token', '');

        if ($idCart <= 0 || !$this->module instanceof HDCartReminder || !$this->module->verifyCartToken($idCart, $token)) {
            Tools::redirect($this->context->link->getPageLink('cart', true, null, ['action' => 'show']));
            return;
        }

        $sourceCart = new Cart($idCart);
        if (!Validate::isLoadedObject($sourceCart) || $sourceCart->orderExists()) {
            Tools::redirect($this->context->link->getPageLink('cart', true, null, ['action' => 'show']));
            return;
        }

        // Case 1: The customer is already logged in with the exact same account -> restore their cart directly
        if ($this->context->customer->isLogged() && (int) $this->context->customer->id === (int) $sourceCart->id_customer) {
            $this->context->cookie->id_cart = (int) $sourceCart->id;
            $this->context->cart = $sourceCart;
            $this->context->cookie->write();
            Tools::redirect($this->context->link->getPageLink('cart', true, null, ['action' => 'show']));
            return;
        }

        // Case 2: Visitor not logged in (e.g. clicked from mobile mail app)
        // Security best practice: NEVER auto-authenticate a customer via an email link.
        // Instead, populate the visitor's active cart with the exact same available products.
        if (!Validate::isLoadedObject($this->context->cart) || $this->context->cart->orderExists()) {
            $newCart = new Cart();
            $newCart->id_shop = (int) $this->context->shop->id;
            $newCart->id_shop_group = (int) $this->context->shop->id_shop_group;
            $newCart->id_lang = (int) $this->context->language->id;
            $newCart->id_currency = (int) ($sourceCart->id_currency ?: $this->context->currency->id);
            $newCart->secure_key = (string) $this->context->customer->secure_key;
            $newCart->add();
            $this->context->cart = $newCart;
            $this->context->cookie->id_cart = (int) $newCart->id;
            $this->context->cookie->write();
        }

        $activeCart = $this->context->cart;
        $existingProducts = [];
        foreach ($activeCart->getProducts(true) as $ep) {
            $key = (int) $ep['id_product'] . '_' . (int) $ep['id_product_attribute'];
            $existingProducts[$key] = (int) $ep['cart_quantity'];
        }

        foreach ($sourceCart->getProducts(true) as $prod) {
            $idProd = (int) $prod['id_product'];
            $idAttr = (int) $prod['id_product_attribute'];
            $qty = max(1, (int) $prod['cart_quantity']);
            $key = $idProd . '_' . $idAttr;

            if (!isset($existingProducts[$key])) {
                $activeCart->updateQty($qty, $idProd, $idAttr, false, 'up');
            }
        }

        $activeCart->save();
        Tools::redirect($this->context->link->getPageLink('cart', true, null, ['action' => 'show']));
    }

    protected function handleOptOut(): void
    {
        $email = trim((string) Tools::getValue('email', ''));
        $token = (string) Tools::getValue('token', '');
        $success = false;

        if (
            $email !== ''
            && Validate::isEmail($email)
            && $this->module instanceof HDCartReminder
            && $this->module->verifyOptOutToken($email, $token)
        ) {
            $this->module->recordOptOut($email);
            $success = true;
        }

        $iso = strtolower((string) $this->context->language->iso_code);
        $copy = ($this->module instanceof HDCartReminder)
            ? $this->module->getOptOutMessages($iso)
            : [
                'title' => 'Cart reminder unsubscribe',
                'ok' => 'Your preference has been saved: you will no longer receive abandoned cart reminder emails.',
                'err' => 'This unsubscribe link is invalid or incomplete.',
                'cta' => 'Return to the store',
            ];

        $this->context->smarty->assign([
            'omcr_success' => $success,
            'omcr_copy' => $copy,
            'omcr_shop_url' => $this->context->link->getPageLink('index', true),
            'omcr_accent_color' => ($this->module instanceof HDCartReminder) ? $this->module->getAccentColor() : '#adc813',
        ]);

        $this->setTemplate('module:hdcartreminder/views/templates/front/optout.tpl');
    }
}
