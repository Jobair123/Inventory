<?php
namespace App\Controller;

use App\Entity\Inventory;
use App\Repository\ItemRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class InventoryStatsController extends AbstractController
{
    #[Route('/inventory/{id}/stats.json', name: 'app_inventory_stats_json')]
    public function statsJson(Inventory $inventory, ItemRepository $itemRepo): Response
    {
        $this->denyAccessUnlessGranted('INVENTORY_VIEW', $inventory);

        $items = $inventory->getItems();

        // --- Item counts ---
        $itemCount   = count($items);
        $fieldCount  = count($inventory->getFields());
        $userCount   = count($inventory->getReaders()) + count($inventory->getWriters()) + 1;

        // --- Numeric field aggregations ---
        $numericStats = [];
        foreach ($inventory->getFields() as $field) {
            if ($field->getType() === 'number') {
                $values = [];
                foreach ($items as $item) {
                    foreach ($item->getFieldValues() as $fv) {
                        if ($fv->getField() === $field && is_numeric($fv->getValue())) {
                            $values[] = (float) $fv->getValue();
                        }
                    }
                }
                if (!empty($values)) {
                    $numericStats[$field->getTitle()] = [
                        'min' => min($values),
                        'max' => max($values),
                        'avg' => array_sum($values) / count($values),
                    ];
                }
            }
        }

        // --- Most frequent values ---
        $frequentValues = [];
        foreach ($inventory->getFields() as $field) {
            $counts = [];
            foreach ($items as $item) {
                foreach ($item->getFieldValues() as $fv) {
                    if ($fv->getField() === $field) {
                        $val = $fv->getValue();
                        $counts[$val] = ($counts[$val] ?? 0) + 1;
                    }
                }
            }
            if (!empty($counts)) {
                arsort($counts);
                $topKey = array_key_first($counts);
                $frequentValues[$field->getTitle()] = [
                    'value' => $topKey,
                    'count' => $counts[$topKey],
                ];
            }
        }

        // --- Usage trends ---
        $trend = [];
        foreach ($items as $item) {
            if ($item->getCreatedAt()) {
                $day = $item->getCreatedAt()->format('Y-m-d');
                $trend[$day] = ($trend[$day] ?? 0) + 1;
            }
        }
        ksort($trend);

        // --- Average price trend (custom field) ---
    $avgPriceTrend = [];
    $priceBuckets = [];
    foreach ($items as $item) {
        if ($item->getCreatedAt()) {
            $day = $item->getCreatedAt()->format('Y-m-d');
            foreach ($item->getFieldValues() as $fv) {
                if (strtolower($fv->getField()->getTitle()) === 'price' && is_numeric($fv->getValue())) {
                    $priceBuckets[$day][] = (float) $fv->getValue();
                }
            }
        }
    }
    foreach ($priceBuckets as $day => $prices) {
        $avgPriceTrend[$day] = array_sum($prices) / count($prices);
    }
    ksort($avgPriceTrend);


        return $this->json([
            'itemCount'      => $itemCount,
            'fieldCount'     => $fieldCount,
            'userCount'      => $userCount,
            'numericStats'   => $numericStats,
            'frequentValues' => $frequentValues,
            'trend'          => $trend,
            'avgPriceTrend'  => $avgPriceTrend,
        ]);
    }
}