  <?php if (empty($openCalls)): ?>

                    <p>Er zijn momenteel geen open oproepen.</p>

                <?php else: ?>

                    <?php foreach ($openCalls as $call): ?>

                        <article class="mechanic-open-card">

                            <span class="mechanic-status mechanic-status-open">
                                Open
                            </span>

                            <h3>
                                <?php echo htmlspecialchars(
                                    $call['problem_description'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </h3>

                            <p class="mechanic-vehicle">
                                <?php echo htmlspecialchars(
                                    $call['brand'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                                <?php echo htmlspecialchars(
                                    $call['model'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </p>

                            <p>
                                <strong>Locatie:</strong>
                                <?php echo htmlspecialchars(
                                    $call['location'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </p>

                            <p>
                                <strong>Binnengekomen:</strong>
                                <?php echo date(
                                    'H:i:s · d-m-Y',
                                    strtotime($call['created_at'])
                                ); ?>
                            </p>

                            <button type="button" class="open-call-details">
                                Bekijk details
                            </button>

                            <dialog
                                class="call-dialog"
                                aria-labelledby="call-title-<?php echo htmlspecialchars($call['id']); ?>">

                                <div class="call-dialog-header">

                                    <div>
                                        <h2 id="call-title-<?php echo htmlspecialchars($call['id']); ?>">
                                            <?php echo htmlspecialchars($call['first_name']); ?>
                                            <?php echo htmlspecialchars($call['last_name']); ?>
                                        </h2>

                                        <p class="call-dialog-reference">
                                            Oproep #<?php echo htmlspecialchars($call['id']); ?>
                                        </p>
                                    </div>

                                    <button
                                        type="button"
                                        class="close-call-details"
                                        aria-label="Sluiten">
                                        &times;
                                    </button>

                                </div>

                                <h3>Oproep</h3>

                                <p>
                                    <strong>Locatie:</strong>
                                    <?php echo htmlspecialchars($call['location']); ?>
                                </p>

                                <p>
                                    <strong>Probleem:</strong>
                                    <?php echo htmlspecialchars($call['problem_description']); ?>
                                </p>

                                <p>
                                    <strong>Binnengekomen:</strong>
                                    <?php echo htmlspecialchars($call['created_at']); ?>
                                </p>

                                <h3>Voertuig</h3>

                                <p>
                                    <strong>Nummerplaat:</strong>
                                    <?php echo htmlspecialchars($call['license_plate']); ?>
                                </p>

                                <p>
                                    <strong>Merk:</strong>
                                    <?php echo htmlspecialchars($call['brand']); ?>
                                </p>

                                <p>
                                    <strong>Model:</strong>
                                    <?php echo htmlspecialchars($call['model']); ?>
                                </p>

                                <p>
                                    <strong>Kleur:</strong>
                                    <?php echo htmlspecialchars($call['color']); ?>
                                </p>

                                <div class="call-dialog-actions">

                                    <form method="post" action="p-dashboard.php">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                                        <input
                                            type="hidden"
                                            name="call_id"
                                            value="<?php echo htmlspecialchars($call['id']); ?>">

                                        <button type="submit" name="accept_call">
                                            Oproep aannemen
                                        </button>

                                    </form>

                                    <button type="button" disabled>
                                        Oproep weigeren
                                    </button>

                                </div>

                            </dialog>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>