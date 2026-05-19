<?php
namespace Thinkbeat\Logviewer\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Config\ScopeConfigInterface;

class Delete extends Action
{
    public const ADMIN_RESOURCE = 'Thinkbeat_Logviewer::logviewer';

    /**
     * @var DirectoryList
     */
    protected $directoryList;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @param Action\Context $context
     * @param \Magento\Framework\App\Filesystem\DirectoryList $directoryList
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Action\Context $context,
        \Magento\Framework\App\Filesystem\DirectoryList $directoryList,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->directoryList = $directoryList;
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

        if (!$this->scopeConfig->getValue('thinkbeat_logviewer/general/allow_delete')) {
            $this->messageManager->addErrorMessage(__('Log deletion is disabled.'));
            return $this->_redirect('*/*/index');
        }

        $id = $this->getRequest()->getParam('id');
        if (!$id) {
            $this->messageManager->addErrorMessage(__('Invalid log file.'));
            return $this->_redirect('*/*/index');
        }

        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $filename = base64_decode($id);
        $logDir = $this->directoryList->getPath(DirectoryList::VAR_DIR) . '/log';
        $filePath = $logDir . '/' . $filename;

        // Security check
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        if (strpos($filePath, $logDir) !== 0 || !file_exists($filePath)) {
            $this->messageManager->addErrorMessage(__('Log file does not exist.'));
            return $this->_redirect('*/*/index');
        }

        try {
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            unlink($filePath);
            $this->messageManager->addSuccessMessage(__('You deleted the log file %1.', $filename));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Error deleting log file: %1', $e->getMessage()));
        }

        return $this->_redirect('*/*/index');
    }
}
