<?php
namespace Thinkbeat\Logviewer\Ui\DataProvider;

use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\SearchCriteriaBuilder;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\DataProviderInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Config\ScopeConfigInterface;

class LogFileDataProvider implements DataProviderInterface
{
    /** @var string */
    protected $name;
    /** @var string */
    protected $primaryFieldName;
    /** @var string */
    protected $requestFieldName;
    /** @var array */
    protected $meta = [];
    /** @var array */
    protected $data = [];
    /** @var DirectoryList */
    protected $directoryList;
    /** @var RequestInterface */
    protected $request;
    /** @var SearchCriteriaBuilder */
    protected $searchCriteriaBuilder;
    /** @var FilterBuilder */
    protected $filterBuilder;
    /** @var ScopeConfigInterface */
    protected $scopeConfig;

    /**
     * Constructor
     *
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param DirectoryList $directoryList
     * @param RequestInterface $request
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param FilterBuilder $filterBuilder
     * @param ScopeConfigInterface $scopeConfig
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        DirectoryList $directoryList,
        RequestInterface $request,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        FilterBuilder $filterBuilder,
        ScopeConfigInterface $scopeConfig,
        array $meta = [],
        array $data = []
    ) {
        $this->name = $name;
        $this->primaryFieldName = $primaryFieldName;
        $this->requestFieldName = $requestFieldName;
        $this->directoryList = $directoryList;
        $this->request = $request;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->filterBuilder = $filterBuilder;
        $this->scopeConfig = $scopeConfig;
        $this->meta = $meta;
        $this->data = $data;
    }

    /**
     * Get name
     *
     * @return string
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * Get primary field name
     *
     * @return string
     */
    public function getPrimaryFieldName()
    {
        return $this->primaryFieldName;
    }

    /**
     * Get request field name
     *
     * @return string
     */
    public function getRequestFieldName()
    {
        return $this->requestFieldName;
    }

    /**
     * Get meta
     *
     * @return array
     */
    public function getMeta()
    {
        $meta = $this->meta;

        $filesPerPage = (int)$this->scopeConfig->getValue('thinkbeat_logviewer/general/files_per_page');
        if ($filesPerPage > 0) {
            $pagingConfig = &$meta['listing_top']['children']['listing_paging']['arguments']['data']['config'];
            $pagingConfig['pageSize'] = $filesPerPage;
            
            // Inject into available options so the frontend JS doesn't reject it
            $pagingConfig['sizesConfig']['component'] = 'Magento_Ui/js/grid/paging/sizes';
            $pagingConfig['sizesConfig']['options'][$filesPerPage] = [
                'value' => $filesPerPage,
                'label' => (string)$filesPerPage
            ];
        }

        $sortColumn = $this->scopeConfig->getValue('thinkbeat_logviewer/general/default_sort_column');
        $sortDir = $this->scopeConfig->getValue('thinkbeat_logviewer/general/default_sort_dir');
        
        if ($sortColumn && $sortDir) {
            $col = &$meta['thinkbeat_logviewer_file_columns']['children'][$sortColumn];
            $col['arguments']['data']['config']['sorting'] = $sortDir;
        }

        return $meta;
    }

    /**
     * Get field set meta info
     *
     * @param string $fieldSetName
     * @return array
     */
    public function getFieldSetMetaInfo($fieldSetName)
    {
        return isset($this->meta[$fieldSetName]) ? $this->meta[$fieldSetName] : [];
    }

    /**
     * Get fields meta info
     *
     * @param string $fieldSetName
     * @return array
     */
    public function getFieldsMetaInfo($fieldSetName)
    {
        return isset($this->meta[$fieldSetName]['children']) ? $this->meta[$fieldSetName]['children'] : [];
    }

    /**
     * Get field meta info
     *
     * @param string $fieldSetName
     * @param string $fieldName
     * @return array
     */
    public function getFieldMetaInfo($fieldSetName, $fieldName)
    {
        return isset($this->meta[$fieldSetName]['children'][$fieldName])
            ? $this->meta[$fieldSetName]['children'][$fieldName]
            : [];
    }

    /**
     * Set config data
     *
     * @param mixed $config
     * @return $this
     */
    public function setConfigData($config)
    {
        return $this;
    }

    /**
     * Get config data
     *
     * @return mixed
     */
    public function getConfigData()
    {
        return isset($this->data['config']) ? $this->data['config'] : [];
    }

    /**
     * Set limit
     *
     * @param int $offset
     * @param int $size
     * @return $this
     */
    public function setLimit($offset, $size)
    {
        return $this;
    }

    /**
     * Add order
     *
     * @param string $field
     * @param string $direction
     * @return $this
     */
    public function addOrder($field, $direction)
    {
        return $this;
    }

    /**
     * Add filter
     *
     * @param \Magento\Framework\Api\Filter $filter
     * @return $this
     */
    public function addFilter(\Magento\Framework\Api\Filter $filter)
    {
        return $this;
    }

    /**
     * Get search criteria
     *
     * @return \Magento\Framework\Api\Search\SearchCriteriaInterface
     */
    public function getSearchCriteria()
    {
        return $this->searchCriteriaBuilder->create();
    }

    /**
     * Get search result
     *
     * @return \Magento\Framework\Api\Search\SearchResultInterface|null
     */
    public function getSearchResult()
    {
        return null;
    }

    /**
     * Get data
     *
     * @return array
     */
    public function getData()
    {
        $logDir = $this->directoryList->getPath(DirectoryList::VAR_DIR) . '/log';
        $files = [];
        
        $allowedTypesConfig = $this->scopeConfig->getValue('thinkbeat_logviewer/general/allowed_file_types');
        $exploded = explode(',', strtolower((string)$allowedTypesConfig));
        $allowedTypes = array_filter(array_map('trim', $exploded));
        if (empty($allowedTypes)) {
            $allowedTypes = ['log', 'txt']; // Default fallback
        }
        
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        if (is_dir($logDir)) {
            $iterator = new \DirectoryIterator($logDir);
            foreach ($iterator as $fileinfo) {
                if ($fileinfo->isFile()) {
                    $ext = strtolower($fileinfo->getExtension());
                    if (!in_array($ext, $allowedTypes)) {
                        continue;
                    }
                    
                    $files[] = [
                        'id' => base64_encode($fileinfo->getFilename()),
                        'filename' => $fileinfo->getFilename(),
                        'size' => $fileinfo->getSize(),
                        'updated_at' => date('Y-m-d H:i:s', $fileinfo->getMTime())
                    ];
                }
            }
        }

        // Handle sorting
        $sortColumnConfig = $this->scopeConfig->getValue('thinkbeat_logviewer/general/default_sort_column')
            ?: 'updated_at';
        $sortDirConfig = $this->scopeConfig->getValue('thinkbeat_logviewer/general/default_sort_dir') ?: 'desc';

        $sortField = $this->request->getParam('sorting');
        if (empty($sortField)) {
            $field = $sortColumnConfig;
            $direction = $sortDirConfig;
        } else {
            $field = is_array($sortField) ? ($sortField['field'] ?? $sortColumnConfig) : $sortColumnConfig;
            $direction = is_array($sortField) ? ($sortField['direction'] ?? $sortDirConfig) : $sortDirConfig;
        }

        usort($files, function ($a, $b) use ($field, $direction) {
            if ($a[$field] == $b[$field]) {
                return 0;
            }
            $res = $a[$field] > $b[$field] ? 1 : -1;
            return $direction === 'asc' ? $res : -$res;
        });

        // Handle filtering (search)
        $filters = $this->request->getParam('filters', []);
        if (!empty($filters['filename'])) {
            $search = strtolower($filters['filename']);
            $files = array_filter($files, function ($file) use ($search) {
                return strpos(strtolower($file['filename']), $search) !== false;
            });
        }

        $totalRecords = count($files);

        // Handle pagination
        $filesPerPageConfig = (int)$this->scopeConfig->getValue('thinkbeat_logviewer/general/files_per_page');
        $filesPerPageConfig = $filesPerPageConfig > 0 ? $filesPerPageConfig : 20;

        $paging = $this->request->getParam('paging', []);
        $pageSize = (int)($paging['pageSize'] ?? $filesPerPageConfig);
        $current = (int)($paging['current'] ?? 1);
        
        $files = array_slice($files, ($current - 1) * $pageSize, $pageSize);

        return [
            'totalRecords' => $totalRecords,
            'items' => array_values($files)
        ];
    }
}
