<?php

require_once __DIR__ . '/Database.php';

class ProfileVaultManager {

    /**
     * Saves a delivery address into the PostgreSQL user_addresses table.
     */
    public static function saveAddress(string $userId, array $data): array {
        $db = Database::connect();

        $label = trim($data['label'] ?? 'Home') ?: 'Home';
        $recipientName = trim($data['recipient_name'] ?? 'Krewe Member');
        $streetAddress = trim($data['street_address'] ?? '');
        $apartment = trim($data['apartment'] ?? ($data['delivery_notes'] ?? '')) ?: null;
        $city = trim($data['city'] ?? 'Port of Spain') ?: 'Port of Spain';
        $postalCode = trim($data['postal_code'] ?? ($data['country'] ?? 'Trinidad')) ?: 'Trinidad';
        $phone = trim($data['phone'] ?? '+1 (868) 555-0199');
        $isDefault = !empty($data['is_default']);

        if ($streetAddress === '') {
            return ['success' => false, 'message' => 'Street address is required.'];
        }

        try {
            $db->beginTransaction();

            if ($isDefault) {
                $resetStmt = $db->prepare("UPDATE user_addresses SET is_default = FALSE WHERE user_id = ?");
                $resetStmt->execute([$userId]);
            } else {
                // Make first address default automatically
                $cntStmt = $db->prepare("SELECT COUNT(*) FROM user_addresses WHERE user_id = ?");
                $cntStmt->execute([$userId]);
                if ((int)$cntStmt->fetchColumn() === 0) {
                    $isDefault = true;
                }
            }

            $stmt = $db->prepare("
                INSERT INTO user_addresses (
                    user_id, label, recipient_name, street_address, apartment, city, postal_code, phone, is_default, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                RETURNING id
            ");
            $stmt->execute([
                $userId,
                $label,
                $recipientName,
                $streetAddress,
                $apartment,
                $city,
                $postalCode,
                $phone,
                $isDefault ? 'true' : 'false'
            ]);
            $newId = $stmt->fetchColumn();

            $db->commit();
            return [
                'success' => true,
                'id' => $newId,
                'message' => "Delivery address ($label) saved to your Address Book!"
            ];
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'message' => 'Failed to save address: ' . $e->getMessage()];
        }
    }

    /**
     * Retrieves all saved delivery addresses for a user.
     */
    public static function getAddresses(string $userId): array {
        try {
            $db = Database::connect();
            $stmt = $db->prepare("
                SELECT *,
                       COALESCE(postal_code, 'Trinidad') AS country,
                       COALESCE(apartment, '') AS delivery_notes
                FROM user_addresses
                WHERE user_id = ?
                ORDER BY is_default DESC, created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Deletes a saved delivery address owned by the user.
     */
    public static function deleteAddress(string $userId, int $addressId): bool {
        try {
            $db = Database::connect();
            $stmt = $db->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
            $stmt->execute([$addressId, $userId]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Tokenizes and masks a payment card, storing ONLY the masked last 4 digits ("•••• •••• •••• 4242")
     * and a mock gateway token in PostgreSQL user_saved_cards. Raw PAN and CVC are immediately discarded.
     */
    public static function saveCard(string $userId, array $data): array {
        $db = Database::connect();

        $cardholderName = trim($data['cardholder_name'] ?? 'Krewe Member');
        $rawCardNumber = preg_replace('/\D/', '', $data['card_number'] ?? '');
        $expiry = trim($data['expiry'] ?? ($data['expiry_date'] ?? '12/28')) ?: '12/28';
        $isDefault = !empty($data['is_default']);

        // Immediately discard any raw CVC passed in $data
        unset($data['cvc'], $data['cardCvc'], $data['card_number']);

        $last4 = substr($rawCardNumber, -4);
        if (strlen($last4) < 4) {
            $last4 = '4242';
        }

        // Detect brand from leading digit or explicit parameter
        $brand = trim($data['brand'] ?? '');
        if ($brand === '') {
            $firstDigit = substr($rawCardNumber, 0, 1);
            if ($firstDigit === '4') {
                $brand = 'Visa';
            } elseif ($firstDigit === '5' || $firstDigit === '2') {
                $brand = 'Mastercard';
            } elseif ($firstDigit === '3') {
                $brand = 'Amex';
            } else {
                $brand = 'Visa';
            }
        }

        // Format strict masked display string and generate mock gateway token
        $maskedNumber = '•••• •••• •••• ' . $last4;
        $gatewayToken = 'tok_jb_vault_' . bin2hex(random_bytes(8));

        try {
            $db->beginTransaction();

            if ($isDefault) {
                $resetStmt = $db->prepare("UPDATE user_saved_cards SET is_default = FALSE WHERE user_id = ?");
                $resetStmt->execute([$userId]);
            } else {
                $cntStmt = $db->prepare("SELECT COUNT(*) FROM user_saved_cards WHERE user_id = ?");
                $cntStmt->execute([$userId]);
                if ((int)$cntStmt->fetchColumn() === 0) {
                    $isDefault = true;
                }
            }

            $stmt = $db->prepare("
                INSERT INTO user_saved_cards (
                    user_id, cardholder_name, brand, masked_number, last4, expiry, gateway_token, is_default, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                RETURNING id
            ");
            $stmt->execute([
                $userId,
                $cardholderName,
                $brand,
                $maskedNumber,
                $last4,
                $expiry,
                $gatewayToken,
                $isDefault ? 'true' : 'false'
            ]);
            $newId = $stmt->fetchColumn();

            $db->commit();
            return [
                'success' => true,
                'id' => $newId,
                'masked_number' => $maskedNumber,
                'gateway_token' => $gatewayToken,
                'message' => "Card ($maskedNumber) tokenized and vaulted securely!"
            ];
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'message' => 'Failed to vault card: ' . $e->getMessage()];
        }
    }

    /**
     * Retrieves all vaulted payment cards for a user.
     */
    public static function getCards(string $userId): array {
        try {
            $db = Database::connect();
            $stmt = $db->prepare("
                SELECT id, user_id, cardholder_name,
                       brand, brand AS card_brand,
                       masked_number, last4,
                       expiry, expiry AS expiry_date,
                       gateway_token, is_default, created_at
                FROM user_saved_cards
                WHERE user_id = ?
                ORDER BY is_default DESC, created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Deletes a vaulted card owned by the user.
     */
    public static function deleteCard(string $userId, int $cardId): bool {
        try {
            $db = Database::connect();
            $stmt = $db->prepare("DELETE FROM user_saved_cards WHERE id = ? AND user_id = ?");
            $stmt->execute([$cardId, $userId]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}
