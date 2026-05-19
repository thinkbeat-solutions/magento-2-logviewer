<?php
namespace Thinkbeat\Logviewer\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

class Index extends Action
{
    public const ADMIN_RESOURCE = 'Thinkbeat_Logviewer::logviewer';

    /**
     * @var \Magento\Framework\View\Result\PageFactory
     */
    protected $resultPageFactory;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @param Action\Context $context
     * @param \Magento\Framework\View\Result\PageFactory $resultPageFactory
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->resultPageFactory = $resultPageFactory;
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

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Thinkbeat_Logviewer::logviewer');
        $resultPage->getConfig()->getTitle()->prepend(__('Log Viewer'));
        return $resultPage;
    }
}
