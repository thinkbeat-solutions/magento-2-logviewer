<?php
namespace Thinkbeat\Logviewer\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Config\ScopeConfigInterface;

class View extends Action
{
    public const ADMIN_RESOURCE = 'Thinkbeat_Logviewer::logviewer';

    /**
     * @var \Magento\Framework\View\Result\PageFactory
     */
    protected $resultPageFactory;

    /**
     * @var DirectoryList
     */
    protected $directoryList;

    /**
     * @var \Magento\Framework\Registry
     */
    protected $registry;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @param Action\Context $context
     * @param \Magento\Framework\View\Result\PageFactory $resultPageFactory
     * @param DirectoryList $directoryList
     * @param \Magento\Framework\Registry $registry
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Framework\App\Filesystem\DirectoryList $directoryList,
        \Magento\Framework\Registry $registry,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->resultPageFactory = $resultPageFactory;
        $this->directoryList = $directoryList;
        $this->registry = $registry;
        $this->scopeConfig = $scopeConfig;
        parent::__construct($context);
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        if (!$this->scopeConfig->getValue('thinkbeat_logviewer/general/enabled')) {
            $this->messageManager->addErrorMessage(__('The Log Viewer extension is currently disabled.'));
            return $this->_redirect('adminhtml/dashboard/index');
        }

        $id = $this->getRequest()->getParam('id');
        if (!$id) {
            $this->messageManager->addErrorMessage(__('Invalid log file.'));
            return $this->_redirect('*/*/index');
        }

        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $filename = (string)base64_decode($id, true);
        $logDir = $this->directoryList->getPath(DirectoryList::VAR_DIR) . '/log';
        $filePath = $logDir . '/' . $filename;

        // Security check
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        if (strpos($filePath, $logDir) !== 0 || !file_exists($filePath)) {
            $this->messageManager->addErrorMessage(__('Log file does not exist.'));
            return $this->_redirect('*/*/index');
        }

        // Register filename for block to use
        $this->registry->register('logviewer_filename', $filename);
        $this->registry->register('logviewer_filepath', $filePath);

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Thinkbeat_Logviewer::logviewer');
        $resultPage->getConfig()->getTitle()->prepend(__('View Log: %1', $filename));
        return $resultPage;
    }
}
