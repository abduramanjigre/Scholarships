<section class="mt-4" aria-labelledby="usage-heading">
    <h2 id="usage-heading">Usage statistics</h2>
    <p class="text-muted">Account and bookmark totals reflect current records. Search rankings count logged filter activity across all dates.</p>
    <?php if ($usageReports === null): ?>
        <p class="alert alert-warning" role="status">Usage statistics are temporarily unavailable.</p>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-lg-2 g-3">
            <?php foreach ($usageReports as $title => $report): ?>
                <div class="col">
                    <div class="card h-100">
                        <div class="card-body">
                            <?php if ($report['rows']): ?>
                                <table class="table table-sm caption-top mb-0">
                                    <caption class="h5 text-body"><?= e($title) ?></caption>
                                    <thead>
                                        <tr>
                                            <th scope="col"><?= e($report['label_heading']) ?></th>
                                            <th scope="col" class="text-end"><?= e($report['count_heading']) ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($report['rows'] as $row): ?>
                                            <tr>
                                                <th scope="row" class="fw-normal text-break"><?= e($row['label']) ?></th>
                                                <td class="text-end"><?= e(number_format((int)$row['total'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <h3 class="h5"><?= e($title) ?></h3>
                                <p class="text-muted mb-0">No activity recorded yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
