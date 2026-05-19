<?php
namespace Thinkbeat\Logviewer\Model\Config\Source;

/**
 * Sort Column config source
 */
class SortColumn implements \Magento\Framework\Option\ArrayInterface
{
    /**
     * Get options
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => 'filename', 'label' => __('Filename')],
            ['value' => 'updated_at', 'label' => __('Last Updated Time')],
            ['value' => 'size', 'label' => __('File Size')]
        ];
    }
}
