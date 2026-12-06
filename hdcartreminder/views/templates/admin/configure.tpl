{literal}
<style>
  .omcr-kpi-grid { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
  .omcr-kpi-card { flex: 1 1 180px; background: #fff; border: 1px solid #dbe6e9; border-radius: 6px; padding: 14px 16px; border-left: 4px solid #adc813; }
  .omcr-kpi-label { font-size: 12px; color: #6c868e; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px; }
  .omcr-kpi-val { font-size: 22px; font-weight: 700; color: #363a41; }
  .omcr-badge-lang { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: 600; background: #eef2f4; color: #363a41; }
  .omcr-badge-ok { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 11px; font-weight: 600; background: #e8f5e9; color: #2e7d32; }
  .omcr-badge-warn { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 11px; font-weight: 600; background: #fff3e0; color: #ef6c00; }
  .omcr-badge-info { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 11px; font-weight: 600; background: #e3f2fd; color: #1565c0; }
  .omcr-badge-danger { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 11px; font-weight: 600; background: #ffebee; color: #c62828; }
  .omcr-protection-bar { background: #f3f8fb; border: 1px solid #d4e5f0; border-radius: 5px; padding: 8px 12px; margin-bottom: 12px; font-size: 12px; color: #365263; }
  .omcr-protection-box { background: #fafbfc; border: 1px solid #e5e8eb; border-radius: 6px; padding: 14px 16px; margin-bottom: 16px; }
  .omcr-items-list { margin: 4px 0 0; padding-left: 16px; font-size: 12px; color: #555; }
  .omcr-batch-bar { background: #f8faf3; border: 1px solid #d4e38c; border-radius: 6px; padding: 14px 16px; margin-top: 14px; }
  .omcr-voucher-box { background: #fff; border: 1px dashed #adc813; border-radius: 5px; padding: 12px; margin-top: 10px; }
  .omcr-btn-green { background-color: #adc813 !important; border-color: #9ab30e !important; color: #fff !important; }
  .omcr-btn-green:hover { background-color: #98b10f !important; }
  .omcr-modal-open { display: block !important; opacity: 1 !important; background: rgba(0,0,0,0.45); overflow-y: auto; }
</style>
{/literal}

{foreach from=$omcr_notifications item=notif}
  <div class="alert alert-{$notif.type|escape:'html':'UTF-8'}">
    {$notif.text|escape:'html':'UTF-8'}
  </div>
{/foreach}

<div class="panel">
  <div class="panel-heading">
    <i class="icon-envelope"></i>
    HDCartReminder — Relance Panier (Manuelle &amp; Auto CRON)
    <span class="badge" style="margin-left:8px;">v{$omcr_version|escape:'html':'UTF-8'} · PS 1.7.7+</span>
  </div>

  <!-- KPIs -->
  <div class="omcr-kpi-grid">
    <div class="omcr-kpi-card">
      <div class="omcr-kpi-label">Paniers abandonnés (30 j)</div>
      <div class="omcr-kpi-val">{$omcr_stats.eligible_30d|intval}</div>
    </div>
    <div class="omcr-kpi-card">
      <div class="omcr-kpi-label">Relances envoyées</div>
      <div class="omcr-kpi-val">{$omcr_stats.total_sent|intval}</div>
    </div>
    <div class="omcr-kpi-card">
      <div class="omcr-kpi-label">Commandes converties</div>
      <div class="omcr-kpi-val">{$omcr_stats.converted_orders|intval}</div>
    </div>
    <div class="omcr-kpi-card">
      <div class="omcr-kpi-label">CA récupéré (TTC)</div>
      <div class="omcr-kpi-val" style="color:#6d8006;">{$omcr_stats.recovered_revenue|escape:'html':'UTF-8'}</div>
    </div>
  </div>

  <!-- Navigation Tabs -->
  <ul class="nav nav-tabs" style="margin-bottom: 18px;">
    <li class="{if $omcr_active_tab == 'carts'}active{/if}">
      <a href="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=carts">
        <i class="icon-shopping-cart"></i> Paniers abandonnés ({$omcr_carts|@count})
      </a>
    </li>
    <li class="{if $omcr_active_tab == 'history'}active{/if}">
      <a href="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=history">
        <i class="icon-time"></i> Historique &amp; Conversions ({$omcr_history|@count})
      </a>
    </li>
    <li class="{if $omcr_active_tab == 'cron'}active{/if}">
      <a href="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=cron">
        <i class="icon-refresh"></i> Relance auto (CRON)
        {if $omcr_cron.enabled}
          <span class="omcr-badge-ok" style="margin-left:4px;">ACTIF</span>
        {else}
          <span class="omcr-badge-lang" style="margin-left:4px;">INACTIF</span>
        {/if}
      </a>
    </li>
    <li class="{if $omcr_active_tab == 'settings'}active{/if}">
      <a href="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=settings">
        <i class="icon-cogs"></i> Paramètres &amp; E-mail de test
      </a>
    </li>
  </ul>

  {* ==================== TAB 1 : ABANDONED CARTS ==================== *}
  {if $omcr_active_tab == 'carts'}
    <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=carts" class="form-inline" style="margin-bottom:16px;padding:12px;background:#f8f9fa;border:1px solid #e5e8eb;border-radius:5px;">
      <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">
      <input type="hidden" name="omcr_tab" value="carts">
      <input type="hidden" name="submitOmcrFilter" value="1">

      <div class="form-group" style="margin-right:10px;margin-bottom:6px;">
        <label style="margin-right:4px;">Min (h)</label>
        <input type="number" min="0" name="filter_min_hours" value="{$omcr_filters.min_hours|intval}" class="form-control" style="width:70px;">
      </div>
      <div class="form-group" style="margin-right:10px;margin-bottom:6px;">
        <label style="margin-right:4px;">Max (j)</label>
        <input type="number" min="1" name="filter_max_days" value="{$omcr_filters.max_days|intval}" class="form-control" style="width:70px;">
      </div>
      <div class="form-group" style="margin-right:10px;margin-bottom:6px;">
        <label style="margin-right:4px;">Montant min (€)</label>
        <input type="number" step="0.01" min="0" name="filter_min_amount" value="{$omcr_filters.min_amount|escape:'html':'UTF-8'}" class="form-control" style="width:85px;">
      </div>
      <div class="form-group" style="margin-right:10px;margin-bottom:6px;">
        <label style="margin-right:4px;">Statut</label>
        <select name="filter_status" class="form-control">
          <option value="unreminded" {if $omcr_filters.status == 'unreminded'}selected{/if}>Non relancés</option>
          <option value="reminded" {if $omcr_filters.status == 'reminded'}selected{/if}>Déjà relancés</option>
          <option value="all" {if $omcr_filters.status == 'all'}selected{/if}>Tous</option>
        </select>
      </div>
      <div class="form-group" style="margin-right:10px;margin-bottom:6px;">
        <label style="margin-right:4px;">Langue</label>
        <select name="filter_lang" class="form-control">
          <option value="0">Toutes</option>
          {foreach from=$omcr_languages item=lang}
            <option value="{$lang.id_lang|intval}" {if $omcr_filters.id_lang == $lang.id_lang}selected{/if}>{$lang.iso_code|upper|escape:'html':'UTF-8'}</option>
          {/foreach}
        </select>
      </div>
      <div class="form-group" style="margin-right:10px;margin-bottom:6px;">
        <input type="text" name="filter_search" value="{$omcr_filters.search|escape:'html':'UTF-8'}" placeholder="Nom, e-mail, #panier..." class="form-control" style="width:190px;">
      </div>
      <button type="submit" class="btn btn-default" style="margin-bottom:6px;">
        <i class="icon-search"></i> Filtrer
      </button>
    </form>

    <div class="omcr-protection-bar">
      <i class="icon-shield"></i>
      <strong>Protections anti-harcèlement :</strong>
      {if $omcr_protection.exclude_ordered}faux abandons (commandés depuis) masqués{else}faux abandons non filtrés{/if}
      ·
      {if $omcr_protection.dedup_customer}doublons regroupés (1 panier/client){else}tous les paniers affichés{/if}
      ·
      {if $omcr_protection.cooldown_days > 0}
        délai de repos client (cooldown) : <strong>{$omcr_protection.cooldown_days|intval} jour(s)</strong>
      {else}
        délai de repos client désactivé
      {/if}
      <a href="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=settings#omcr-protection-settings" style="margin-left:8px;">Modifier</a>
    </div>

    {if empty($omcr_carts)}
      <div class="alert alert-info">
        Aucun panier abandonné ne correspond à ces filtres. Essayez d'élargir l'ancienneté ou de passer le statut sur « Tous ».
      </div>
    {else}
      <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=carts" id="omcr-batch-form">
        <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">

        <div class="table-responsive">
          <table class="table table-striped table-hover">
            <thead>
              <tr>
                <th style="width:32px;"><input type="checkbox" id="omcr-check-all" title="Tout sélectionner"></th>
                <th>Panier</th>
                <th>Client</th>
                <th>Produits</th>
                <th class="text-right">Total TTC</th>
                <th>Statut</th>
                <th class="text-right" style="min-width:240px;">Action manuelle</th>
              </tr>
            </thead>
            <tbody>
              {foreach from=$omcr_carts item=c}
                <tr>
                  <td>
                    {if !$c.is_optout}
                      <input type="checkbox" class="omcr-cart-cb" name="selected_carts[]" value="{$c.id_cart|intval}">
                    {/if}
                  </td>
                  <td>
                    <strong>#{$c.id_cart|intval}</strong><br>
                    <small class="text-muted">{$c.date_upd|escape:'html':'UTF-8'}</small>
                    {if $c.hidden_duplicates > 0}
                      <br><span class="omcr-badge-info" title="Ce client possède d'autres paniers abandonnés plus anciens : seul le plus récent est affiché">+{$c.hidden_duplicates|intval} doublon(s) masqué(s)</span>
                    {/if}
                  </td>
                  <td>
                    <strong>{$c.firstname|escape:'html':'UTF-8'} {$c.lastname|escape:'html':'UTF-8'}</strong>
                    <span class="omcr-badge-lang">{$c.iso_code|escape:'html':'UTF-8'}</span>
                    {if $c.newsletter}<span class="omcr-badge-ok" title="Abonné newsletter">NL</span>{/if}
                    <br>
                    <small>{$c.email|escape:'html':'UTF-8'}</small>
                    {if $c.recent_order_id > 0}
                      <br><span class="omcr-badge-info" title="Commande antérieure récente passée par ce client avant ce panier">A déjà commandé (#{$c.recent_order_id|intval} · {if $c.recent_order_days == 0}aujourd'hui{else}il y a {$c.recent_order_days|intval} j{/if})</span>
                    {/if}
                  </td>
                  <td>
                    <strong>{$c.items_count|intval} article(s)</strong>
                    <ul class="omcr-items-list">
                      {foreach from=$c.items item=it name=itloop}
                        {if $smarty.foreach.itloop.index < 4}
                          <li>
                            {$it.name|escape:'html':'UTF-8'}{if $it.attributes} <em>({$it.attributes|escape:'html':'UTF-8'})</em>{/if}
                            × {$it.qty|intval} — {$it.total|escape:'html':'UTF-8'}
                          </li>
                        {/if}
                      {/foreach}
                      {if $c.items|@count > 4}
                        <li><em>+ {$c.items|@count - 4} autre(s) produit(s)…</em></li>
                      {/if}
                    </ul>
                  </td>
                  <td class="text-right" style="white-space:nowrap;">
                    <strong>{$c.total_formatted|escape:'html':'UTF-8'}</strong>
                  </td>
                  <td>
                    {if $c.is_optout}
                      <span class="omcr-badge-danger">Désinscrit (RGPD)</span>
                    {elseif $c.in_cooldown}
                      <span class="omcr-badge-warn" title="Ce client a déjà reçu une relance récemment (délai de repos actif)">En repos (encore {$c.cooldown_days_left|intval} j)</span><br>
                      <small class="text-muted">Relancé le {$c.cooldown_last_sent|escape:'html':'UTF-8'}</small>
                    {elseif $c.reminder_count > 0}
                      <span class="omcr-badge-warn">Relancé ×{$c.reminder_count|intval}</span><br>
                      <small class="text-muted">{$c.last_reminded|escape:'html':'UTF-8'}</small>
                    {else}
                      <span class="omcr-badge-ok">À relancer</span>
                    {/if}
                  </td>
                  <td class="text-right" style="white-space:nowrap;">
                    {if !$c.is_optout}
                      {if !$c.in_cooldown && $c.reminder_count == 0}
                        <button
                          type="button"
                          class="btn btn-sm omcr-btn-green"
                          onclick="omcrQuickSend({$c.id_cart|intval}, '{$c.email|escape:'javascript':'UTF-8'}')"
                          title="Envoyer immédiatement la relance sans remise">
                          <i class="icon-envelope"></i> Relancer
                        </button>
                      {/if}
                      <button
                        type="button"
                        class="btn btn-sm btn-default"
                        onclick="omcrOpenModal({$c.id_cart|intval}, '{$c.firstname|escape:'javascript':'UTF-8'} {$c.lastname|escape:'javascript':'UTF-8'}', '{$c.email|escape:'javascript':'UTF-8'}', '{$c.total_formatted|escape:'javascript':'UTF-8'}')"
                        title="Ajouter un mot personnalisé ou choisir une remise ponctuelle">
                        <i class="icon-tag"></i> + Options / Remise…
                      </button>
                    {else}
                      <span class="text-muted">—</span>
                    {/if}
                  </td>
                </tr>
              {/foreach}
            </tbody>
          </table>
        </div>

        <!-- Batch send panel (NO discount by default!) -->
        <div class="omcr-batch-bar">
          <div style="font-weight:700;margin-bottom:10px;">
            <i class="icon-paper-plane"></i> Envoi groupé aux paniers cochés
          </div>
          <div class="row">
            <div class="col-md-6" style="margin-bottom:10px;">
              <label>Mot personnalisé facultatif (ajouté dans l'e-mail)</label>
              <input type="text" name="batch_custom_note" class="form-control" placeholder="Ex. N'hésitez pas si vous avez une question sur les coloris !">
            </div>
            <div class="col-md-6" style="padding-top:22px;">
              <label style="font-weight:600;margin-right:16px;cursor:pointer;">
                <input type="checkbox" name="batch_include_voucher" id="omcr-batch-voucher-cb" value="1">
                Joindre un bon de réduction personnel <em>(décoché par défaut)</em>
              </label>
              <label style="font-weight:normal;cursor:pointer;">
                <input type="checkbox" name="batch_allow_resend" value="1">
                Ignorer le délai de repos (cooldown) / autoriser si déjà relancé
              </label>
            </div>
          </div>

          <div id="omcr-batch-voucher-box" class="omcr-voucher-box" style="display:none;">
            <div class="row">
              <div class="col-md-3">
                <label>Type de remise</label>
                <select name="batch_voucher_type" class="form-control">
                  <option value="percent" {if $omcr_voucher_defaults.type == 'percent'}selected{/if}>Pourcentage (%)</option>
                  <option value="amount" {if $omcr_voucher_defaults.type == 'amount'}selected{/if}>Montant fixe (€ TTC)</option>
                  <option value="free_shipping" {if $omcr_voucher_defaults.type == 'free_shipping'}selected{/if}>Frais de port offerts</option>
                </select>
              </div>
              <div class="col-md-3">
                <label>Valeur (% ou €)</label>
                <input type="number" step="0.01" min="0" name="batch_voucher_value" value="{$omcr_voucher_defaults.value|escape:'html':'UTF-8'}" class="form-control">
              </div>
              <div class="col-md-3">
                <label>Validité (jours)</label>
                <input type="number" min="1" max="365" name="batch_voucher_days" value="{$omcr_voucher_defaults.days|intval}" class="form-control">
              </div>
              <div class="col-md-3">
                <label>Minimum commande (€)</label>
                <input type="number" step="0.01" min="0" name="batch_voucher_min_amount" value="{$omcr_voucher_defaults.min_amount|escape:'html':'UTF-8'}" class="form-control">
              </div>
            </div>
          </div>

          <div style="margin-top:12px;">
            <button type="submit" name="submitOmcrSendBatch" class="btn omcr-btn-green" onclick="return confirm('Envoyer la relance aux paniers sélectionnés ?');">
              <i class="icon-envelope"></i> Envoyer aux paniers cochés
            </button>
          </div>
        </div>
      </form>

      <!-- Hidden form for 1-click single send without discount -->
      <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=carts" id="omcr-quick-form" style="display:none;">
        <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">
        <input type="hidden" name="submitOmcrSendSingle" value="1">
        <input type="hidden" name="single_id_cart" id="omcr-quick-cart" value="0">
        <input type="hidden" name="single_include_voucher" value="0">
        <input type="hidden" name="single_allow_resend" value="0">
      </form>

      <!-- Modal for single cart send with custom note and/or optional discount -->
      <div class="modal fade" id="omcrSingleModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog">
          <div class="modal-content">
            <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=carts">
              <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">
              <input type="hidden" name="single_id_cart" id="omcr-modal-cart-id" value="0">

              <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="icon-envelope"></i> Relancer le panier <span id="omcr-modal-cart-label"></span></h4>
              </div>
              <div class="modal-body">
                <p id="omcr-modal-customer-info" style="margin-bottom:12px;"></p>

                <div class="form-group">
                  <label>Mot personnalisé facultatif</label>
                  <textarea name="single_custom_note" rows="3" class="form-control" placeholder="Ex. Bonjour, n'hésitez pas à nous contacter si vous avez une question sur votre sélection ou la livraison !"></textarea>
                </div>

                <div class="checkbox" style="margin-top:12px;">
                  <label style="font-weight:700;">
                    <input type="checkbox" name="single_include_voucher" id="omcr-single-voucher-cb" value="1">
                    Joindre un bon de réduction personnel à usage unique <em>(non coché par défaut)</em>
                  </label>
                </div>

                <div class="checkbox" style="margin-top:6px;">
                  <label style="font-weight:normal;color:#666;">
                    <input type="checkbox" name="single_allow_resend" id="omcr-single-allow-resend-cb" value="1">
                    Forcer l'envoi même si ce client est en délai de repos (cooldown) ou déjà relancé
                  </label>
                </div>

                <div id="omcr-single-voucher-box" class="omcr-voucher-box" style="display:none;">
                  <div class="row">
                    <div class="col-sm-6 form-group">
                      <label>Type de remise</label>
                      <select name="single_voucher_type" class="form-control">
                        <option value="percent" {if $omcr_voucher_defaults.type == 'percent'}selected{/if}>Pourcentage (%)</option>
                        <option value="amount" {if $omcr_voucher_defaults.type == 'amount'}selected{/if}>Montant fixe (€ TTC)</option>
                        <option value="free_shipping" {if $omcr_voucher_defaults.type == 'free_shipping'}selected{/if}>Frais de port offerts</option>
                      </select>
                    </div>
                    <div class="col-sm-6 form-group">
                      <label>Valeur (% ou €)</label>
                      <input type="number" step="0.01" min="0" name="single_voucher_value" value="{$omcr_voucher_defaults.value|escape:'html':'UTF-8'}" class="form-control">
                    </div>
                    <div class="col-sm-6 form-group">
                      <label>Validité (jours)</label>
                      <input type="number" min="1" max="365" name="single_voucher_days" value="{$omcr_voucher_defaults.days|intval}" class="form-control">
                    </div>
                    <div class="col-sm-6 form-group">
                      <label>Minimum commande (€)</label>
                      <input type="number" step="0.01" min="0" name="single_voucher_min_amount" value="{$omcr_voucher_defaults.min_amount|escape:'html':'UTF-8'}" class="form-control">
                    </div>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                <button type="submit" name="submitOmcrSendSingle" class="btn omcr-btn-green">
                  <i class="icon-envelope"></i> Envoyer cette relance
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    {/if}

  {* ==================== TAB 2 : HISTORY & CONVERSIONS ==================== *}
  {elseif $omcr_active_tab == 'history'}
    <h4>Dernières relances envoyées</h4>
    {if empty($omcr_history)}
      <div class="alert alert-info">Aucune relance n'a encore été envoyée.</div>
    {else}
      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>Date d'envoi</th>
              <th>Mode</th>
              <th>Panier</th>
              <th>Client</th>
              <th class="text-right">Panier TTC</th>
              <th>Remise jointe</th>
              <th>Conversion</th>
            </tr>
          </thead>
          <tbody>
            {foreach from=$omcr_history item=h}
              <tr>
                <td>{$h.date_sent|escape:'html':'UTF-8'}</td>
                <td>
                  {if isset($h.source) && $h.source == 'cron'}
                    <span class="omcr-badge-info">Auto (CRON)</span>
                  {else}
                    <span class="omcr-badge-lang">Manuel</span>
                  {/if}
                </td>
                <td>#{$h.id_cart|intval}</td>
                <td>
                  <strong>{$h.firstname|escape:'html':'UTF-8'} {$h.lastname|escape:'html':'UTF-8'}</strong>
                  <span class="omcr-badge-lang">{$h.iso_code|escape:'html':'UTF-8'}</span><br>
                  <small>{$h.email|escape:'html':'UTF-8'}</small>
                </td>
                <td class="text-right">{$h.cart_total_formatted|escape:'html':'UTF-8'}</td>
                <td>
                  {if $h.voucher_code}
                    <code>{$h.voucher_code|escape:'html':'UTF-8'}</code>
                    <small>({$h.voucher_summary|escape:'html':'UTF-8'})</small>
                  {else}
                    <span class="text-muted">Aucune remise</span>
                  {/if}
                </td>
                <td>
                  {if $h.converted_order_id > 0}
                    <span class="omcr-badge-ok">Commandé (#{$h.converted_order_id|intval} — {$h.converted_total_formatted|escape:'html':'UTF-8'})</span>
                  {else}
                    <span class="text-muted">En attente</span>
                  {/if}
                </td>
              </tr>
            {/foreach}
          </tbody>
        </table>
      </div>
    {/if}

    {if !empty($omcr_optouts)}
      <hr>
      <h4>Clients désinscrits des rappels de panier (RGPD)</h4>
      <table class="table table-condensed">
        <thead>
          <tr><th>E-mail</th><th>Date</th><th>Action</th></tr>
        </thead>
        <tbody>
          {foreach from=$omcr_optouts item=o}
            <tr>
              <td>{$o.email|escape:'html':'UTF-8'}</td>
              <td>{$o.date_add|escape:'html':'UTF-8'}</td>
              <td>
                <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=history" style="display:inline;">
                  <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">
                  <input type="hidden" name="remove_id_optout" value="{$o.id_optout|intval}">
                  <button type="submit" name="submitOmcrRemoveOptout" class="btn btn-xs btn-default">Réautoriser</button>
                </form>
              </td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    {/if}

  {* ==================== TAB 3 : AUTOMATED CRON REMINDERS ==================== *}
  {elseif $omcr_active_tab == 'cron'}
    <div class="omcr-protection-bar">
      <i class="icon-shield"></i>
      <strong>Mode automatique respectueux (anti-harcèlement) :</strong>
      1 seule relance maximum par panier (jamais de renvoi automatique) · respect strict du délai de repos client (<strong>{$omcr_protection.cooldown_days|intval} j</strong>) ·
      exclusion temps réel si commande passée entre-temps · respect des désinscriptions RGPD · verrou anti-chevauchement.
      <a href="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=settings#omcr-protection-settings" style="margin-left:8px;">Régler le cooldown</a>
    </div>

    <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=cron">
      <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">

      <div class="omcr-protection-box">
        <div class="checkbox" style="margin-top:0;margin-bottom:14px;">
          <label style="font-size:15px;font-weight:700;cursor:pointer;">
            <input type="checkbox" name="cron_enabled" value="1" {if $omcr_cron.enabled}checked{/if}>
            Activer l'envoi automatique des relances paniers via tâche CRON
          </label>
          <p class="help-block" style="margin:4px 0 0 20px;">
            Désactivé par défaut. Tant que cette case n'est pas cochée, aucun e-mail automatique ne part, même si la tâche CRON est déjà programmée sur votre hébergement.
          </p>
        </div>

        <div class="row">
          <div class="col-md-3 form-group">
            <label>Âge minimum du panier (heures)</label>
            <input type="number" min="1" max="720" name="cron_min_hours" value="{$omcr_cron.min_hours|intval}" class="form-control">
            <p class="help-block">Ex. <strong>24 h</strong> : laisse le temps au client de finaliser seul sans pression.</p>
          </div>
          <div class="col-md-3 form-group">
            <label>Âge maximum du panier (jours)</label>
            <input type="number" min="1" max="90" name="cron_max_days" value="{$omcr_cron.max_days|intval}" class="form-control">
            <p class="help-block">Ex. <strong>7 j</strong> : évite de déterrer d'anciens paniers lors de l'activation.</p>
          </div>
          <div class="col-md-3 form-group">
            <label>Montant minimum (€ TTC)</label>
            <input type="number" step="0.01" min="0" name="cron_min_amount" value="{$omcr_cron.min_amount|escape:'html':'UTF-8'}" class="form-control">
            <p class="help-block">Laissez <strong>0</strong> pour tous les paniers non vides.</p>
          </div>
          <div class="col-md-3 form-group">
            <label>Max. e-mails par passage CRON</label>
            <input type="number" min="1" max="100" name="cron_max_per_run" value="{$omcr_cron.max_per_run|intval}" class="form-control">
            <p class="help-block">Lisse les envois SMTP (ex. <strong>15</strong> par exécution).</p>
          </div>
        </div>

        <div class="row">
          <div class="col-md-3 form-group">
            <label>Heure de début d'envoi (0–23h)</label>
            <input type="number" min="0" max="23" name="cron_hour_start" value="{$omcr_cron.hour_start|intval}" class="form-control">
          </div>
          <div class="col-md-3 form-group">
            <label>Heure de fin d'envoi (1–24h)</label>
            <input type="number" min="1" max="24" name="cron_hour_end" value="{$omcr_cron.hour_end|intval}" class="form-control">
            <p class="help-block">Plage recommandée : <strong>9h à 19h</strong> (aucun e-mail envoyé la nuit).</p>
          </div>
          <div class="col-md-6 form-group" style="padding-top:22px;">
            <label style="display:block;font-weight:600;cursor:pointer;margin-bottom:8px;">
              <input type="checkbox" name="cron_include_voucher" value="1" {if $omcr_cron.include_voucher}checked{/if}>
              Joindre automatiquement un bon de réduction personnel (valeurs par défaut de l'onglet Paramètres) — <em>décoché par défaut</em>
            </label>
            <label style="display:block;font-weight:normal;cursor:pointer;">
              <input type="checkbox" name="cron_only_newsletter" value="1" {if $omcr_cron.only_newsletter}checked{/if}>
              Limiter l'envoi automatique aux clients abonnés à la newsletter uniquement
            </label>
          </div>
        </div>

        <div style="margin-top:8px;">
          <button type="submit" name="submitOmcrCronSettings" class="btn omcr-btn-green">
            <i class="icon-save"></i> Enregistrer les paramètres CRON
          </button>
          <button type="submit" name="submitOmcrCronDryRun" class="btn btn-default" style="margin-left:8px;">
            <i class="icon-eye-open"></i> Simuler maintenant (sans envoyer d'e-mail)
          </button>
        </div>
      </div>
    </form>

    {if $omcr_cron_dry_result !== null}
      <div class="panel" style="border:1px solid #bcd8e8;background:#f8fcff;">
        <h4 style="margin-top:0;">
          <i class="icon-eye-open"></i> Résultat de la simulation (Dry-run — 0 e-mail envoyé)
        </h4>
        <p>
          Paniers qui seraient relancés avec les réglages actuels : <strong>{$omcr_cron_dry_result.eligible_found|intval}</strong>
          {if $omcr_cron_dry_result.skipped > 0}
            · Ignorés par les filtres anti-harcèlement : <strong>{$omcr_cron_dry_result.skipped|intval}</strong>
          {/if}
        </p>
        {if empty($omcr_cron_dry_result.details)}
          <div class="alert alert-info" style="margin-bottom:0;">
            Aucun panier ne correspond actuellement aux critères CRON (âge {$omcr_cron.min_hours|intval} h – {$omcr_cron.max_days|intval} j, non relancé, hors cooldown et non commandé).
          </div>
        {else}
          <div class="table-responsive">
            <table class="table table-condensed table-striped" style="margin-bottom:0;">
              <thead>
                <tr>
                  <th>Panier</th>
                  <th>Client</th>
                  <th>Langue</th>
                  <th>Dernière modif.</th>
                  <th>Articles</th>
                  <th class="text-right">Total TTC</th>
                </tr>
              </thead>
              <tbody>
                {foreach from=$omcr_cron_dry_result.details item=d}
                  <tr>
                    <td><strong>#{$d.id_cart|intval}</strong></td>
                    <td>{$d.customer|escape:'html':'UTF-8'} <small class="text-muted">({$d.email|escape:'html':'UTF-8'})</small></td>
                    <td><span class="omcr-badge-lang">{$d.iso_code|escape:'html':'UTF-8'}</span></td>
                    <td>{$d.date_upd|escape:'html':'UTF-8'}</td>
                    <td>{$d.items_count|intval}</td>
                    <td class="text-right"><strong>{$d.total_formatted|escape:'html':'UTF-8'}</strong></td>
                  </tr>
                {/foreach}
              </tbody>
            </table>
          </div>
        {/if}
      </div>
    {/if}

    <div class="row">
      <div class="col-md-8">
        <div class="omcr-protection-box">
          <h4 style="margin-top:0;"><i class="icon-link"></i> Configuration de la tâche CRON (tout hébergeur)</h4>
          <p class="help-block" style="margin-top:0;">
            Programmez un appel <strong>toutes les heures</strong> (recommandé : <code>0 * * * *</code>) dans le planificateur CRON de votre hébergeur (Infomaniak, OVH, Plesk, cPanel, serveur VPS…) avec l'une des deux méthodes ci-dessous :
          </p>
          <div class="form-group">
            <label>Méthode 1 — URL CRON HTTP (la plus simple sur hébergement mutualisé)</label>
            <input type="text" class="form-control" readonly value="{$omcr_cron_url|escape:'html':'UTF-8'}" onclick="this.select()">
            <p class="help-block">Astuce : ajoutez <code>&amp;dry_run=1</code> à la fin de l'URL pour tester le JSON sans rien envoyer.</p>
          </div>
          <div class="form-group">
            <label>Méthode 2 — Commande CLI serveur (crontab)</label>
            <input type="text" class="form-control" readonly value="{$omcr_cron_cli|escape:'html':'UTF-8'}" onclick="this.select()">
            <p class="help-block">Options CLI disponibles : <code>--dry-run</code> (simulation) et <code>--id-shop=1</code> (multiboutique).</p>
          </div>
          <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=cron" style="display:inline;">
            <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">
            <button type="submit" name="submitOmcrCronRegenToken" class="btn btn-xs btn-default" onclick="return confirm('Régénérer le jeton secret ? L\'ancienne URL CRON cessera de fonctionner.');">
              <i class="icon-refresh"></i> Régénérer le jeton secret CRON
            </button>
          </form>
        </div>
      </div>
      <div class="col-md-4">
        <div class="omcr-protection-box">
          <h4 style="margin-top:0;"><i class="icon-time"></i> Dernier passage CRON</h4>
          {if $omcr_cron_last_run}
            <p style="margin-bottom:6px;"><strong>Date :</strong> {$omcr_cron_last_run.date|escape:'html':'UTF-8'}</p>
            <p style="margin-bottom:6px;"><strong>Éligibles détectés :</strong> {$omcr_cron_last_run.eligible_found|intval}</p>
            <p style="margin-bottom:6px;"><strong>Relances envoyées :</strong> <span class="omcr-badge-ok">{$omcr_cron_last_run.sent|intval}</span></p>
            <p style="margin-bottom:6px;"><strong>Ignorés (protections) :</strong> {$omcr_cron_last_run.skipped|intval}</p>
            {if $omcr_cron_last_run.errors > 0}
              <p style="margin-bottom:0;"><strong>Bloqués / erreurs :</strong> <span class="omcr-badge-danger">{$omcr_cron_last_run.errors|intval}</span></p>
            {/if}
          {else}
            <p class="text-muted" style="margin-bottom:0;">Aucune exécution CRON réelle enregistrée pour le moment.</p>
          {/if}
        </div>
      </div>
    </div>

  {* ==================== TAB 4 : SETTINGS & TEST EMAIL ==================== *}
  {elseif $omcr_active_tab == 'settings'}
    <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=settings">
      <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">

      <h4>
        Textes de l'e-mail par langue
        <span class="omcr-badge-ok" style="margin-left:8px;vertical-align:middle;">{$omcr_lang_configs|@count} langue(s) active(s) détectée(s)</span>
      </h4>
      <p class="help-block" style="margin-top:-4px;margin-bottom:14px;">
        Chaque langue active dans PrestaShop dispose automatiquement de son propre modèle d'e-mail et de ses textes personnalisables.
      </p>
      {assign var="omcr_lang_count" value=$omcr_lang_configs|@count}
      {if $omcr_lang_count == 1}
        {assign var="omcr_lang_col" value="col-md-12"}
      {elseif $omcr_lang_count == 2 || $omcr_lang_count == 4}
        {assign var="omcr_lang_col" value="col-md-6"}
      {else}
        {assign var="omcr_lang_col" value="col-md-4"}
      {/if}
      <div class="row">
        {foreach from=$omcr_lang_configs item=lc}
          <div class="{$omcr_lang_col}" style="margin-bottom:16px;">
            <div style="border:1px solid #e5e8eb;border-radius:6px;padding:12px;background:#fafbfc;">
              <h5 style="margin-top:0;"><span class="omcr-badge-lang">{$lc.iso_code|upper|escape:'html':'UTF-8'}</span> {$lc.name|escape:'html':'UTF-8'}</h5>
              <div class="form-group">
                <label>Objet de l'e-mail</label>
                <input type="text" name="email_subject_{$lc.id_lang|intval}" value="{$lc.subject|escape:'html':'UTF-8'}" class="form-control">
              </div>
              <div class="form-group">
                <label>Salutation <small class="text-muted">(variable <code>{literal}{firstname}{/literal}</code>)</small></label>
                <input type="text" name="email_greeting_{$lc.id_lang|intval}" value="{$lc.greeting|escape:'html':'UTF-8'}" class="form-control">
              </div>
              <div class="form-group">
                <label>Message d'introduction</label>
                <textarea name="email_intro_{$lc.id_lang|intval}" rows="4" class="form-control">{$lc.intro|escape:'html':'UTF-8'}</textarea>
              </div>
              <div class="form-group">
                <label>Texte du bouton d'action</label>
                <input type="text" name="email_cta_{$lc.id_lang|intval}" value="{$lc.cta_label|escape:'html':'UTF-8'}" class="form-control">
              </div>
              <div class="form-group">
                <label>Signature</label>
                <textarea name="email_signature_{$lc.id_lang|intval}" rows="2" class="form-control">{$lc.signature|escape:'html':'UTF-8'}</textarea>
              </div>
              <hr style="margin:10px 0;">
              <div style="font-size:12px;font-weight:600;color:#6c868e;margin-bottom:8px;">
                Textes du bloc remise <em>(affichés uniquement si un bon est joint)</em>
              </div>
              <div class="form-group">
                <label>Texte au-dessus du code <small class="text-muted">(optionnel : <code>{literal}{summary}{/literal}</code>)</small></label>
                <input type="text" name="email_voucher_title_{$lc.id_lang|intval}" value="{$lc.voucher_title|escape:'html':'UTF-8'}" class="form-control">
              </div>
              <div class="form-group" style="margin-bottom:0;">
                <label>Mention sous le code <small class="text-muted">(variable <code>{literal}{date}{/literal}</code>)</small></label>
                <input type="text" name="email_voucher_note_{$lc.id_lang|intval}" value="{$lc.voucher_note|escape:'html':'UTF-8'}" class="form-control">
              </div>
            </div>
          </div>
        {/foreach}
      </div>

      <hr>
      <h4>Apparence de l'e-mail &amp; valeurs pré-remplies pour la remise ponctuelle <em>(jamais appliquée automatiquement)</em></h4>
      <div class="row">
        <div class="col-md-2 form-group">
          <label>Couleur d'accent</label>
          <input type="color" name="accent_color" value="{$omcr_accent_color|escape:'html':'UTF-8'}" class="form-control" style="height:34px;padding:2px 4px;">
        </div>
        <div class="col-md-2 form-group">
          <label>Préfixe code</label>
          <input type="text" name="voucher_prefix" value="{$omcr_voucher_defaults.prefix|escape:'html':'UTF-8'}" class="form-control" maxlength="10">
        </div>
        <div class="col-md-2 form-group">
          <label>Type proposé</label>
          <select name="voucher_type" class="form-control">
            <option value="percent" {if $omcr_voucher_defaults.type == 'percent'}selected{/if}>Pourcentage (%)</option>
            <option value="amount" {if $omcr_voucher_defaults.type == 'amount'}selected{/if}>Montant fixe (€ TTC)</option>
            <option value="free_shipping" {if $omcr_voucher_defaults.type == 'free_shipping'}selected{/if}>Frais de port offerts</option>
          </select>
        </div>
        <div class="col-md-2 form-group">
          <label>Valeur (% ou €)</label>
          <input type="number" step="0.01" min="0" name="voucher_value" value="{$omcr_voucher_defaults.value|escape:'html':'UTF-8'}" class="form-control">
        </div>
        <div class="col-md-2 form-group">
          <label>Validité (jours)</label>
          <input type="number" min="1" max="365" name="voucher_days" value="{$omcr_voucher_defaults.days|intval}" class="form-control">
        </div>
        <div class="col-md-2 form-group">
          <label>Minimum (€)</label>
          <input type="number" step="0.01" min="0" name="voucher_min_amount" value="{$omcr_voucher_defaults.min_amount|escape:'html':'UTF-8'}" class="form-control">
        </div>
      </div>

      <hr>
      <h4 id="omcr-protection-settings"><i class="icon-shield"></i> Protection anti-doublons &amp; anti-harcèlement</h4>
      <div class="omcr-protection-box">
        <div class="row">
          <div class="col-md-4 form-group" style="margin-bottom:8px;">
            <label for="omcr-cooldown-days">Délai de repos par client — <em>cooldown</em> (en jours)</label>
            <input type="number" id="omcr-cooldown-days" name="cooldown_days" min="0" max="90" value="{$omcr_protection.cooldown_days|intval}" class="form-control" style="max-width:120px;">
            <p class="help-block" style="margin-top:6px;margin-bottom:0;">
              <strong>Qu'est-ce que le délai de repos (cooldown) ?</strong><br>
              C'est le nombre minimum de jours à attendre avant de pouvoir envoyer une nouvelle relance à une même adresse e-mail, même si le client crée un autre panier abandonné entre-temps. Par exemple, avec <strong>7 jours</strong>, un client relancé aujourd'hui ne recevra aucune autre relance pendant 7 jours afin d'éviter tout harcèlement. Indiquez <strong>0</strong> pour désactiver.
            </p>
          </div>
          <div class="col-md-4 form-group" style="margin-bottom:8px;">
            <div class="checkbox" style="margin-top:24px;">
              <label style="font-weight:600;cursor:pointer;">
                <input type="checkbox" name="exclude_ordered" value="1" {if $omcr_protection.exclude_ordered}checked{/if}>
                Ignorer les faux abandons (client ayant commandé depuis)
              </label>
            </div>
            <p class="help-block" style="margin-top:6px;margin-bottom:0;">
              Masque automatiquement et bloque à l'envoi tout panier si le même client (même compte ou même e-mail) a passé une commande après la création/mise à jour du panier, même pour un montant différent (cas typique d'un doublon de cookie ou d'un changement d'appareil).
            </p>
          </div>
          <div class="col-md-4 form-group" style="margin-bottom:8px;">
            <div class="checkbox" style="margin-top:24px;">
              <label style="font-weight:600;cursor:pointer;">
                <input type="checkbox" name="dedup_customer" value="1" {if $omcr_protection.dedup_customer}checked{/if}>
                Regrouper les paniers doublons par client
              </label>
            </div>
            <p class="help-block" style="margin-top:6px;margin-bottom:0;">
              Si un même client a généré plusieurs paniers abandonnés sur la période (cookies ou sessions multiples), seul son panier le plus récent est affiché dans la liste afin d'éviter toute double relance.
            </p>
          </div>
        </div>
      </div>

      <button type="submit" name="submitOmcrSettings" class="btn omcr-btn-green">
        <i class="icon-save"></i> Enregistrer les paramètres
      </button>
    </form>

    <hr>
    <h4>Envoyer un e-mail de test</h4>
    <form method="post" action="{$omcr_module_url|escape:'html':'UTF-8'}&omcr_tab=settings" class="form-inline" style="background:#f8f9fa;border:1px solid #e5e8eb;border-radius:6px;padding:14px;">
      <input type="hidden" name="omcr_token" value="{$omcr_token|escape:'html':'UTF-8'}">
      <div class="form-group" style="margin-right:10px;">
        <label style="margin-right:6px;">Destinataire</label>
        <input type="email" name="test_email" value="{$omcr_admin_email|escape:'html':'UTF-8'}" required class="form-control" style="width:240px;">
      </div>
      <div class="form-group" style="margin-right:10px;">
        <label style="margin-right:6px;">Langue</label>
        <select name="test_lang" class="form-control">
          {foreach from=$omcr_languages item=lang}
            <option value="{$lang.id_lang|intval}">{$lang.iso_code|upper|escape:'html':'UTF-8'} — {$lang.name|escape:'html':'UTF-8'}</option>
          {/foreach}
        </select>
      </div>
      <div class="checkbox" style="margin-right:14px;">
        <label>
          <input type="checkbox" name="test_include_voucher" value="1"> Simuler avec un bon de réduction
        </label>
      </div>
      <button type="submit" name="submitOmcrSendTest" class="btn btn-default">
        <i class="icon-envelope"></i> Envoyer un test
      </button>
    </form>
  {/if}
</div>

{literal}
<script>
(function() {
  var checkAll = document.getElementById('omcr-check-all');
  if (checkAll) {
    checkAll.addEventListener('change', function() {
      var boxes = document.querySelectorAll('.omcr-cart-cb');
      for (var i = 0; i < boxes.length; i++) {
        boxes[i].checked = checkAll.checked;
      }
    });
  }

  var batchCb = document.getElementById('omcr-batch-voucher-cb');
  var batchBox = document.getElementById('omcr-batch-voucher-box');
  if (batchCb && batchBox) {
    batchCb.addEventListener('change', function() {
      batchBox.style.display = batchCb.checked ? 'block' : 'none';
    });
  }

  var singleCb = document.getElementById('omcr-single-voucher-cb');
  var singleBox = document.getElementById('omcr-single-voucher-box');
  if (singleCb && singleBox) {
    singleCb.addEventListener('change', function() {
      singleBox.style.display = singleCb.checked ? 'block' : 'none';
    });
  }

  var modalEl = document.getElementById('omcrSingleModal');
  if (modalEl) {
    var dismissBtns = modalEl.querySelectorAll('[data-dismiss="modal"]');
    for (var j = 0; j < dismissBtns.length; j++) {
      dismissBtns[j].addEventListener('click', function() {
        modalEl.classList.remove('omcr-modal-open');
      });
    }
  }
})();

function omcrQuickSend(idCart, email) {
  if (!confirm('Envoyer la relance (sans remise) pour le panier #' + idCart + ' à ' + email + ' ?')) {
    return;
  }
  document.getElementById('omcr-quick-cart').value = idCart;
  document.getElementById('omcr-quick-form').submit();
}

function omcrOpenModal(idCart, customerName, email, total) {
  document.getElementById('omcr-modal-cart-id').value = idCart;
  document.getElementById('omcr-modal-cart-label').textContent = '#' + idCart;
  document.getElementById('omcr-modal-customer-info').textContent =
    'Client : ' + customerName + ' (' + email + ') — Total : ' + total;
  var cb = document.getElementById('omcr-single-voucher-cb');
  var box = document.getElementById('omcr-single-voucher-box');
  var resendCb = document.getElementById('omcr-single-allow-resend-cb');
  if (cb) cb.checked = false;
  if (box) box.style.display = 'none';
  if (resendCb) resendCb.checked = false;
  var modalEl = document.getElementById('omcrSingleModal');
  if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
    window.jQuery('#omcrSingleModal').modal('show');
  } else if (modalEl) {
    modalEl.classList.add('omcr-modal-open');
  }
}
</script>
{/literal}
