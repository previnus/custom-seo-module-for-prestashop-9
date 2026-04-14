<section class="seo-section clear">
  <div class="container">
    <div class="row">
      <div class="col-lg-12">
        <div class="p-4  border-topblue-8  bg-white">
          {if $seo_title}
            <div class="section-header section-header-bottom">
              <h2><span class="red">{$seo_title|escape:'html':'UTF-8'}</span></h2>
            </div>
          {/if}
          
          <div class="article-seo clear">
            {if $seo_text}
            <div class="seo-main-text">{$seo_text nofilter}</div>
            {/if}
            
            {if $seo_moretext}
              <div class="moretext" data-seo-moretext>
                <div class="seo-more-text">{$seo_moretext nofilter}</div>
              </div>
            {/if}
          </div>
          
          {if $seo_moretext}
            <button
              type="button"
              class="moreless-button btn btn-link p-0"
              data-seo-toggle="true"
              data-read-more="{l s='Read More' mod='customseosection'}"
              data-read-less="{l s='Read Less' mod='customseosection'}"
              data-read-more-symbol="→"
              data-read-less-symbol="←"
              aria-expanded="false"
            >
              {l s='Read More' mod='customseosection'} →
            </button>
          {/if}
        </div>
      </div>
    </div>
  </div>
</section>
