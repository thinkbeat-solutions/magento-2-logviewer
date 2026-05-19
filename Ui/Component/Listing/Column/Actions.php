<?php
namespace Thinkbeat\Logviewer\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Framework\App\Config\ScopeConfigInterface;

class Actions extends Column
{
    /**
     * @var UrlInterface
     */
    protected $urlBuilder;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param ScopeConfigInterface $scopeConfig
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        ScopeConfigInterface $scopeConfig,
        array $components = [],
        array $data = []
    ) {
        $this->urlBuilder = $urlBuilder;
        $this->scopeConfig = $scopeConfig;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            $allowDownload = $this->scopeConfig->getValue('thinkbeat_logviewer/general/allow_download');
            $allowDelete = $this->scopeConfig->getValue('thinkbeat_logviewer/general/allow_delete');

            foreach ($dataSource['data']['items'] as & $item) {
                if (isset($item['id'])) {
                    $item[$this->getData('name')] = [
                        'view' => [
                            'href' => $this->urlBuilder->getUrl(
                                'thinkbeat_logviewer/index/view',
                                ['id' => $item['id']]
                            ),
                            'label' => __('View')
                        ]
                    ];
                    
                    if ($allowDownload) {
                        $item[$this->getData('name')]['download'] = [
                            'href' => $this->urlBuilder->getUrl(
                                'thinkbeat_logviewer/index/download',
                                ['id' => $item['id']]
                            ),
                            'label' => __('Download')
                        ];
                    }
                    
                    if ($allowDelete) {
                        $item[$this->getData('name')]['delete'] = [
                            'href' => $this->urlBuilder->getUrl(
                                'thinkbeat_logviewer/index/delete',
                                ['id' => $item['id']]
                            ),
                            'label' => __('Delete'),
                            'confirm' => [
                                'title' => __('Delete %1', $item['filename']),
                                'message' => __('Are you sure you want to delete a %1 record?', $item['filename'])
                            ]
                        ];
                    }
                }
            }
        }
        return $dataSource;
    }
}
