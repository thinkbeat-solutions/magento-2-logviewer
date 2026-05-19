<?php
namespace Thinkbeat\Logviewer\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Config\ScopeConfigInterface;

class Tail extends Action
{
    public const ADMIN_RESOURCE = 'Thinkbeat_Logviewer::logviewer';

    /**
     * @var JsonFactory
     */
    protected $resultJsonFactory;

    /**
     * @var \Magento\Framework\App\Filesystem\DirectoryList
     */
    protected $directoryList;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @param Action\Context $context
     * @param JsonFactory $resultJsonFactory
     * @param \Magento\Framework\App\Filesystem\DirectoryList $directoryList
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Action\Context $context,
        JsonFactory $resultJsonFactory,
        \Magento\Framework\App\Filesystem\DirectoryList $directoryList,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->resultJsonFactory = $resultJsonFactory;
        $this->directoryList = $directoryList;
        $this->scopeConfig = $scopeConfig;
        parent::__construct($context);
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        if (!$this->scopeConfig->getValue('thinkbeat_logviewer/general/enabled')) {
            return $result->setData([
                'error' => true,
                'message' => __('The Log Viewer extension is currently disabled.')
            ]);
        }

        $id = $this->getRequest()->getParam('id');
        $lines = (int)$this->scopeConfig->getValue('thinkbeat_logviewer/general/lines_to_show');
        if ($lines <= 0) {
            $lines = 500;
        }
        
        $offset = (int)$this->getRequest()->getParam('offset', -1);

        if (!$id) {
            return $result->setData(['error' => true, 'message' => __('Invalid file ID.')]);
        }

        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $filename = base64_decode($id);
        $logDir = $this->directoryList->getPath(DirectoryList::VAR_DIR) . '/log';
        $filePath = $logDir . '/' . $filename;

        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        if (strpos($filePath, $logDir) !== 0 || !file_exists($filePath)) {
            return $result->setData(['error' => true, 'message' => __('File does not exist.')]);
        }

        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $size = filesize($filePath);
        if ($size === 0) {
            return $result->setData(['lines' => [], 'size' => 0, 'offset' => 0]);
        }

        $data = $this->tailFile($filePath, $lines, $offset);

        return $result->setData($data);
    }

    /**
     * Tail the file
     *
     * @param string $filePath
     * @param int $lines
     * @param int $offset
     * @return array
     */
    protected function tailFile($filePath, $lines, $offset)
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $fileSize = filesize($filePath);
        $isLoadPrevious = false;

        // Start reading position
        $readFromEnd = true;
        if ($offset >= 0 && $offset < $fileSize) {
            $readFromEnd = false; // We might be appending new lines
        }

        if ($offset == -2) {
             // -2 means load previous
             $isLoadPrevious = true;
             // For simplicity, we just increase the lines to show if "load previous" is triggered.
             // Or we read a specific chunk.
             // In this simple version, let's just return the last X lines if it's a new load.
        }

        // To make it simple and robust, let's just use `tail -n $lines` using shell command if available,
        // or a simple PHP implementation that reads the end of the file.
        $text = [];
        
        if ($readFromEnd) {
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            $handle = fopen($filePath, "r");
            $linecounter = $lines;
            $pos = -2;
            $beginning = false;
            
            while ($linecounter > 0) {
                $t = " ";
                while ($t != "\n") {
                    // phpcs:ignore Magento2.Functions.DiscouragedFunction
                    if (fseek($handle, $pos, SEEK_END) == -1) {
                        $beginning = true;
                        break;
                    }
                    // phpcs:ignore Magento2.Functions.DiscouragedFunction
                    $t = fgetc($handle);
                    $pos--;
                }
                $linecounter--;
                if ($beginning) {
                    rewind($handle);
                }
                // phpcs:ignore Magento2.Functions.DiscouragedFunction
                $text[] = fgets($handle);
                if ($beginning) {
                    break;
                }
            }
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            fclose($handle);
            $text = array_reverse($text);
        } else {
            // Read from offset to end (for live tail updates)
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            $handle = fopen($filePath, "r");
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            fseek($handle, $offset);
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            while (($line = fgets($handle)) !== false) {
                $text[] = $line;
            }
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            fclose($handle);
        }
        
        return [
            'lines' => $text,
            'size' => $fileSize,
            'offset' => $fileSize
        ];
    }
}
