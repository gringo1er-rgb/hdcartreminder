{extends file='page.tpl'}

{block name='page_content'}
  <div class="container" style="max-width: 640px; margin: 40px auto; text-align: center; padding: 24px 16px;">
    <h1 style="font-family: Georgia, serif; font-size: 24px; color: #333; margin-bottom: 16px;">
      {$omcr_copy.title|escape:'html':'UTF-8'}
    </h1>
    {if $omcr_success}
      <div class="alert alert-success" role="alert" style="margin-bottom: 24px;">
        {$omcr_copy.ok|escape:'html':'UTF-8'}
      </div>
    {else}
      <div class="alert alert-warning" role="alert" style="margin-bottom: 24px;">
        {$omcr_copy.err|escape:'html':'UTF-8'}
      </div>
    {/if}
    <a href="{$omcr_shop_url|escape:'html':'UTF-8'}" class="btn btn-primary" style="background-color: {$omcr_accent_color|escape:'html':'UTF-8'}; border-color: {$omcr_accent_color|escape:'html':'UTF-8'};">
      {$omcr_copy.cta|escape:'html':'UTF-8'}
    </a>
  </div>
{/block}
