<?php
namespace Thinkbeat\Logviewer\Block\Adminhtml\Log;

use Magento\Backend\Block\Template;

/**
 * View block
 */
class View extends Template
{
    /**
     * @var \Magento\Framework\Registry
     */
    protected $registry;

    /**
     * @param Template\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param array $data
     */
    public function __construct(
        Template\Context $context,
        \Magento\Framework\Registry $registry,
        array $data = []
    ) {
        $this->registry = $registry;
        parent::__construct($context, $data);
    }

    /**
     * Initialize
     *
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();
        $this->pageConfig->getTitle()->set(__('Log File: %1', $this->getLogFilename()));
    }

    /**
     * Get log filename
     *
     * @return mixed
     */
    public function getLogFilename()
    {
        return $this->registry->registry('logviewer_filename');
    }

    /**
     * Get log ID
     *
     * @return string
     */
    public function getLogId()
    {
        return base64_encode($this->getLogFilename());
    }

    /**
     * Get tail URL
     *
     * @return string
     */
    public function getTailUrl()
    {
        return $this->getUrl('thinkbeat_logviewer/index/tail', ['id' => $this->getLogId()]);
    }
    
    /**
     * Get back URL
     *
     * @return string
     */
    public function getBackUrl()
    {
        return $this->getUrl('*/*/index');
    }
}
