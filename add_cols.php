<?php
require_once 'db.php';
try { $db->exec("ALTER TABLE device_requests ADD COLUMN assigned_to INTEGER"); echo "added assigned_to\n"; } catch (Exception $e) { echo "assigned_to: " . $e->getMessage() . "\n"; }
try { $db->exec("ALTER TABLE device_requests ADD COLUMN assigned_by INTEGER"); echo "added assigned_by\n"; } catch (Exception $e) { echo "assigned_by: " . $e->getMessage() . "\n"; }
try { $db->exec("ALTER TABLE device_requests ADD COLUMN specifications TEXT"); echo "added specifications\n"; } catch (Exception $e) { echo "specifications: " . $e->getMessage() . "\n"; }
try { $db->exec("ALTER TABLE device_requests ADD COLUMN priority INTEGER DEFAULT 1"); echo "added priority\n"; } catch (Exception $e) { echo "priority: " . $e->getMessage() . "\n"; }
try { $db->exec("ALTER TABLE device_requests ADD COLUMN serial_numbers TEXT"); echo "added serial_numbers\n"; } catch (Exception $e) { echo "serial_numbers: " . $e->getMessage() . "\n"; }
try { $db->exec("ALTER TABLE device_requests ADD COLUMN vendor VARCHAR(150)"); echo "added vendor\n"; } catch (Exception $e) { echo "vendor: " . $e->getMessage() . "\n"; }
echo "Done\n";