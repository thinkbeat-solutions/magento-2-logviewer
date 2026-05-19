<?php
namespace Thinkbeat\Logviewer\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Config\ScopeConfigInterface;

class Download extends Action
{
    /**
     * Authorization level of a basic admin session
     */
    public const ADMIN_RESOURCE = 'Thinkbeat_Logviewer::logviewer';

    /**
     * @var FileFactory
     */
    protected $fileFactory;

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
     * @param FileFactory $fileFactory
     * @param DirectoryList $directoryList
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Action\Context $context,
        FileFactory $fileFactory,
        \Magento\Framework\App\Filesystem\DirectoryList $directoryList,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->fileFactory = $fileFactory;
        $this->directoryList = $directoryList;
        $this->scopeConfig = $scopeConfig;
        parent::__construct($context);
    }

    /**
     * Execute action
     */
    public function execute()
    {
        if (!$this->scopeConfig->getValue('thinkbeat_logviewer/general/enabled')) {
            $this->messageManager->addErrorMessage(__('The Log Viewer extension is currently disabled.'));
            return $this->_redirect('adminhtml/dashboard/index');
        }

        if (!$this->scopeConfig->getValue('thinkbeat_logviewer/general/allow_download')) {
            $this->messageManager->addErrorMessage(__('Log downloading is disabled.'));
            return $this->_redirect('*/*/index');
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

        return $this->fileFactory->create(
            $filename,
            [
                'type' => 'filename',
                'value' => 'log/' . $filename,
                'rm' => false
            ],
            DirectoryList::VAR_DIR
        );
    }
}
