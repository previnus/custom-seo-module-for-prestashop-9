<?php
use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomSeoSection extends Module implements WidgetInterface
{
    private const MODULE_TITLE = 'Custom SEO Section';
    private const MODULE_AUTHOR = 'Previn Kalisetty Appadu';

    public function __construct()
    {
        $this->name = 'customseosection';
        $this->version = '1.0.0';
        $this->bootstrap = true;
        $this->author = self::MODULE_AUTHOR;

        parent::__construct();

        $this->displayName = $this->l(self::MODULE_TITLE);
        $this->description = $this->l('Dynamic SEO content for all pages with custom HTML section and expandable content.');
    }

    public function install()
    {
        return parent::install() 
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->registerHook('actionCreativeElementsInit')
            && $this->createTable();
    }

    public function uninstall()
    {
        return parent::uninstall()
            && Db::getInstance()->execute('DROP TABLE IF EXISTS '._DB_PREFIX_.'custom_seo');
    }

    private function getCmsPages()
    {
        $languageId = (int) $this->context->language->id;

        return Db::getInstance()->executeS('
            SELECT c.id_cms, cl.meta_title
            FROM ' . _DB_PREFIX_ . 'cms c
            INNER JOIN ' . _DB_PREFIX_ . 'cms_lang cl ON (c.id_cms = cl.id_cms)
            WHERE cl.id_lang = ' . $languageId . '
            ORDER BY cl.meta_title ASC
        ');
    }

    private function getAvailablePageTypes()
    {
        return [
            'index' => $this->l('Home'),
            'cms' => $this->l('CMS'),
            'category' => $this->l('Category'),
            'product' => $this->l('Product'),
            'manufacturer' => $this->l('Manufacturer'),
            'supplier' => $this->l('Supplier'),
            'new-products' => $this->l('New Products'),
            'best-sales' => $this->l('Best Sales'),
            'prices-drop' => $this->l('Prices Drop'),
            'search' => $this->l('Search'),
            'stores' => $this->l('Stores'),
            'contact' => $this->l('Contact'),
            'authentication' => $this->l('Login / Account'),
            'password' => $this->l('Password Reset'),
            'sitemap' => $this->l('Sitemap'),
        ];
    }

    private function createTable()
    {
        // Check if table exists first
        $tableExists = Db::getInstance()->executeS('SHOW TABLES LIKE "'._DB_PREFIX_.'custom_seo"');
        
        if (empty($tableExists)) {
            $sql = "CREATE TABLE "._DB_PREFIX_."custom_seo (
                id INT AUTO_INCREMENT PRIMARY KEY,
                page_type VARCHAR(50),
                page_id INT DEFAULT 0,
                title VARCHAR(255),
                content TEXT,
                moretext TEXT,
                active TINYINT(1) DEFAULT 1
            ) ENGINE="._MYSQL_ENGINE_." DEFAULT CHARSET=utf8;";
            
            return Db::getInstance()->execute($sql);
        }
        
        return true;
    }

    /* ================= WIDGET METHODS ================= */

    public function hookActionCreativeElementsInit()
    {
        if (!class_exists('\CreativeElements\Plugin')) {
            return;
        }

        $widgetFile = __DIR__ . '/elements/widgets/seo_section.php';

        if (!file_exists($widgetFile)) {
            return;
        }

        require_once $widgetFile;

        if (!class_exists('CustomSeoSectionCreativeElementsWidget')) {
            return;
        }

        \CreativeElements\Plugin::instance()->widgets_manager->register_widget_type(
            new \CustomSeoSectionCreativeElementsWidget()
        );
    }

    public function hookActionFrontControllerSetMedia()
    {
        if (!isset($this->context->controller)) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'module-' . $this->name . '-front',
            'modules/' . $this->name . '/views/css/front.css',
            [
                'media' => 'all',
                'priority' => 150,
                'version' => $this->version,
            ]
        );

        $this->context->controller->registerJavascript(
            'module-' . $this->name . '-front',
            'modules/' . $this->name . '/views/js/front.js',
            [
                'position' => 'bottom',
                'priority' => 150,
                'version' => $this->version,
            ]
        );
    }

    public function renderWidget($hookName, array $configuration)
    {
        $seoData = $this->getSeoForCurrentPage();
        
        if (!$seoData || empty($seoData['content'])) {
            return '';
        }

        $this->context->smarty->assign([
            'seo_title'    => $seoData['title'],
            'seo_text'     => $seoData['content'],
            'seo_moretext' => isset($seoData['moretext']) ? $seoData['moretext'] : '',
        ]);

        return $this->fetch('module:'.$this->name.'/views/templates/hook/seo-section.tpl');
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        $seoData = $this->getSeoForCurrentPage();
        
        if (!$seoData) {
            return null;
        }
        
        return [
            'seo_title' => $seoData['title'],
            'seo_text' => $seoData['content'],
            'seo_moretext' => isset($seoData['moretext']) ? $seoData['moretext'] : '',
        ];
    }

    private function getSeoForCurrentPage()
    {
        // Check if controller exists
        if (!isset($this->context->controller)) {
            return null;
        }
        
        $controller = $this->context->controller;
        $pageType = $controller->php_self;
        $id = 0;

        // Determine page type and ID
        if ($pageType == 'cms') {
            $id = (int)Tools::getValue('id_cms');
        } elseif ($pageType == 'category') {
            $id = (int)Tools::getValue('id_category');
        } elseif ($pageType == 'product') {
            $id = (int)Tools::getValue('id_product');
        } elseif ($pageType == 'manufacturer') {
            $id = (int)Tools::getValue('id_manufacturer');
        } elseif ($pageType == 'supplier') {
            $id = (int)Tools::getValue('id_supplier');
        } elseif ($pageType == 'index') {
            $pageType = 'index';
            $id = 0;
        }

        // First try to get specific page content
        $sql = 'SELECT * FROM '._DB_PREFIX_.'custom_seo
                WHERE page_type = "' . pSQL($pageType) . '"
                AND page_id = ' . (int)$id . '
                AND active = 1';

        $result = Db::getInstance()->getRow($sql);

        // If no specific content, try default for this page type
        if (!$result) {
            $sql = 'SELECT * FROM '._DB_PREFIX_.'custom_seo
                    WHERE page_type = "' . pSQL($pageType) . '"
                    AND page_id = 0
                    AND active = 1';
            $result = Db::getInstance()->getRow($sql);
        }

        return $result;
    }

    /* ================= ADMIN FORM ================= */

    public function getContent()
    {
        $this->loadAdminEditorAssets();

        $output = '';
        
        if (Tools::isSubmit('submitSeoModule')) {
            $output .= $this->saveSeo();
        }
        
        if (Tools::isSubmit('deleteSeo')) {
            $output .= $this->deleteSeo();
        }
        
        return $output . $this->renderForm() . $this->renderList();
    }

    private function loadAdminEditorAssets()
    {
        if (!isset($this->context->controller)) {
            return;
        }

        $this->context->controller->addJS(_PS_JS_DIR_ . 'tiny_mce/tiny_mce.js');
        $this->context->controller->addJS(_PS_JS_DIR_ . 'admin/tinymce.inc.js');
    }

    private function saveSeo()
    {
        $page_type = Tools::getValue('page_type');
        $page_id = $page_type === 'cms'
            ? (int) Tools::getValue('cms_page_id', Tools::getValue('page_id'))
            : (int) Tools::getValue('page_id');
        $title = trim(strip_tags((string) Tools::getValue('title')));
        $content = Tools::purifyHTML((string) Tools::getValue('content'));
        $moretext = Tools::purifyHTML((string) Tools::getValue('moretext'));
        $active = (int)Tools::getValue('active', 1);

        // Validate
        if (empty($content)) {
            return $this->displayError($this->l('Content cannot be empty.'));
        }

        if ($title !== '' && !Validate::isGenericName($title)) {
            return $this->displayError($this->l('SEO title contains invalid characters.'));
        }

        if (!Validate::isCleanHtml($content)) {
            return $this->displayError($this->l('Main content contains invalid HTML.'));
        }

        if ($moretext !== '' && !Validate::isCleanHtml($moretext)) {
            return $this->displayError($this->l('More text contains invalid HTML.'));
        }

        $existing = Db::getInstance()->getRow('
            SELECT id FROM '._DB_PREFIX_.'custom_seo
            WHERE page_type = "' . pSQL($page_type) . '"
            AND page_id = ' . (int)$page_id
        );

        $data = [
            'title' => pSQL($title),
            'content' => pSQL($content, true),
            'moretext' => pSQL($moretext, true),
            'active' => $active,
        ];

        if ($existing) {
            $result = Db::getInstance()->update('custom_seo', $data, 'id = ' . (int)$existing['id']);
        } else {
            $data['page_type'] = pSQL($page_type);
            $data['page_id'] = (int)$page_id;
            $result = Db::getInstance()->insert('custom_seo', $data);
        }

        if ($result) {
            return $this->displayConfirmation($this->l('SEO content saved successfully.'));
        }
        
        return $this->displayError($this->l('Error saving SEO content.'));
    }
    
    private function deleteSeo()
    {
        $id = (int)Tools::getValue('id_seo');
        
        if ($id && Db::getInstance()->delete('custom_seo', 'id = ' . $id)) {
            return $this->displayConfirmation($this->l('SEO content deleted successfully.'));
        }
        
        return $this->displayError($this->l('Error deleting SEO content.'));
    }

    private function renderForm()
    {
        $page_type = Tools::getValue('page_type', 'index');
        $page_id = (int)Tools::getValue('page_id', 0);
        $id_seo = (int)Tools::getValue('id_seo', 0);
        $cmsPages = $this->getCmsPages();
        
        $existing = null;
        if ($id_seo > 0) {
            $existing = Db::getInstance()->getRow('
                SELECT * FROM '._DB_PREFIX_.'custom_seo
                WHERE id = ' . (int)$id_seo
            );
            if ($existing) {
                $page_type = $existing['page_type'];
                $page_id = $existing['page_id'];
            }
        } elseif ($page_type && $page_id >= 0) {
            $existing = Db::getInstance()->getRow('
                SELECT * FROM '._DB_PREFIX_.'custom_seo
                WHERE page_type = "' . pSQL($page_type) . '"
                AND page_id = ' . (int)$page_id
            );
        }

        $title = $existing['title'] ?? '';
        $content = $existing['content'] ?? '';
        $moretext = $existing['moretext'] ?? '';
        $active = $existing['active'] ?? 1;

        $html = '
        <div class="panel">
            <div class="panel-heading">
                <i class="icon-cogs"></i> ' . $this->l('SEO Section Settings') . '
            </div>
            <div class="panel-body">
                <form method="post" action="' . $_SERVER['REQUEST_URI'] . '" class="form-horizontal">
                    <input type="hidden" name="token" value="' . Tools::getAdminTokenLite('AdminModules') . '">
                    
                    <div class="form-group">
                        <label class="control-label col-lg-3">' . $this->l('Page Type') . '</label>
                        <div class="col-lg-9">
                            <select name="page_type" class="form-control">
                                ';

        foreach ($this->getAvailablePageTypes() as $type => $label) {
            $html .= '<option value="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '" ' . ($page_type === $type ? 'selected' : '') . '>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>';
        }

        $html .= '
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="control-label col-lg-3">' . $this->l('Page ID') . '</label>
                        <div class="col-lg-9">
                            <input type="text" name="page_id" value="' . (int)$page_id . '" class="form-control js-page-id-input" ' . ($page_type === 'cms' ? 'style="display:none;"' : '') . '>
                            <select name="cms_page_id" class="form-control js-cms-page-select" ' . ($page_type === 'cms' ? '' : 'style="display:none;"') . '>
                                <option value="0">' . htmlspecialchars($this->l('Default CMS content'), ENT_QUOTES, 'UTF-8') . '</option>';

        foreach ($cmsPages as $cmsPage) {
            $cmsId = (int) $cmsPage['id_cms'];
            $cmsTitle = $cmsPage['meta_title'] ?: ('CMS #' . $cmsId);
            $html .= '<option value="' . $cmsId . '" ' . ($page_type === 'cms' && $page_id === $cmsId ? 'selected' : '') . '>' . htmlspecialchars($cmsTitle, ENT_QUOTES, 'UTF-8') . '</option>';
        }

        $html .= '</select>
                            <p class="help-block js-page-id-help">' . $this->l('Enter 0 for default page content, or a specific page ID for non-CMS pages. When CMS is selected, choose the page from the dropdown.') . '</p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="control-label col-lg-3">' . $this->l('SEO Title') . '</label>
                        <div class="col-lg-9">
                            <input type="text" name="title" value="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="control-label col-lg-3">' . $this->l('Main Content') . '</label>
                        <div class="col-lg-9">
                            <textarea name="content" rows="10" class="form-control autoload_rte">' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '</textarea>
                            <p class="help-block">' . $this->l('This content will always be visible.') . '</p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="control-label col-lg-3">' . $this->l('More Text (Expandable)') . '</label>
                        <div class="col-lg-9">
                            <textarea name="moretext" rows="10" class="form-control autoload_rte">' . htmlspecialchars($moretext, ENT_QUOTES, 'UTF-8') . '</textarea>
                            <p class="help-block">' . $this->l('This content will be hidden initially and will appear when clicking "Read More".') . '</p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="control-label col-lg-3">' . $this->l('Active') . '</label>
                        <div class="col-lg-9">
                            <select name="active" class="form-control">
                                <option value="1" ' . ($active == 1 ? "selected" : "") . '>' . $this->l('Yes') . '</option>
                                <option value="0" ' . ($active == 0 ? "selected" : "") . '>' . $this->l('No') . '</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="col-lg-offset-3 col-lg-9">
                            <button type="submit" name="submitSeoModule" class="btn btn-primary">
                                <i class="icon-save"></i> ' . $this->l('Save') . '
                            </button>
                        </div>
                    </div>
                </form>
                <script>
                    document.addEventListener("DOMContentLoaded", function () {
                        var pageTypeSelect = document.querySelector("select[name=\'page_type\']");
                        var pageIdInput = document.querySelector(".js-page-id-input");
                        var cmsPageSelect = document.querySelector(".js-cms-page-select");

                        if (!pageTypeSelect || !pageIdInput || !cmsPageSelect) {
                            return;
                        }

                        var toggleCmsSelector = function () {
                            var isCms = pageTypeSelect.value === "cms";

                            pageIdInput.style.display = isCms ? "none" : "block";
                            cmsPageSelect.style.display = isCms ? "block" : "none";

                            if (isCms) {
                                pageIdInput.value = cmsPageSelect.value;
                            }
                        };

                        pageTypeSelect.addEventListener("change", toggleCmsSelector);
                        cmsPageSelect.addEventListener("change", function () {
                            pageIdInput.value = cmsPageSelect.value;
                        });

                        toggleCmsSelector();

                        if (typeof tinySetup !== "undefined") {
                            tinySetup({
                                editor_selector: "autoload_rte",
                                plugins: "colorpicker link image table code lists advlist autoresize media paste textcolor",
                                toolbar1: "formatselect|bold italic underline strikethrough|alignleft aligncenter alignright justify|bullist numlist|link unlink image media",
                                toolbar2: "blockquote table hr | forecolor backcolor | code | removeformat",
                                menubar: false,
                                statusbar: true,
                                relative_urls: false,
                                remove_script_host: false,
                                convert_urls: false
                            });
                        }
                    });
                </script>
            </div>
        </div>';
        
        return $html;
    }
    
    private function renderList()
    {
        $seoList = Db::getInstance()->executeS('
            SELECT * FROM '._DB_PREFIX_.'custom_seo 
            ORDER BY page_type, page_id
        ');
        
        if (!$seoList) {
            return '';
        }
        
        $html = '<div class="panel">
                    <div class="panel-heading">
                        <i class="icon-list"></i> ' . $this->l('Existing SEO Content') . '
                    </div>
                    <div class="panel-body">
                        <table class="table table-striped">
                            <thead>
                                  <tr>
                                    <th>' . $this->l('ID') . '</th>
                                    <th>' . $this->l('Page Type') . '</th>
                                    <th>' . $this->l('Page ID') . '</th>
                                    <th>' . $this->l('Title') . '</th>
                                    <th>' . $this->l('Has More Text') . '</th>
                                    <th>' . $this->l('Active') . '</th>
                                    <th>' . $this->l('Actions') . '</th>
                                   </tr>
                            </thead>
                            <tbody>';
        
        foreach ($seoList as $seo) {
            $hasMoreText = !empty($seo['moretext']) ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-default">No</span>';
            
            $html .= '<tr>
                        <td>' . $seo['id'] . '</td>
                        <td>' . $seo['page_type'] . '</td>
                        <td>' . $seo['page_id'] . '</td>
                        <td>' . htmlspecialchars($seo['title']) . '</td>
                        <td>' . $hasMoreText . '</td>
                        <td>' . ($seo['active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>') . '</td>
                        <td>
                            <a href="' . $_SERVER['REQUEST_URI'] . '&id_seo=' . $seo['id'] . '" class="btn btn-primary btn-sm">' . $this->l('Edit') . '</a>
                            <a href="' . $_SERVER['REQUEST_URI'] . '&deleteSeo=1&id_seo=' . $seo['id'] . '" class="btn btn-danger btn-sm" onclick="return confirm(\'' . $this->l('Are you sure?') . '\')">' . $this->l('Delete') . '</a>
                        </td>
                      </tr>';
        }
        
        $html .= '</tbody>
                  </table>
                </div>
            </div>';
        
        return $html;
    }
}
