<?php

namespace Tests\Concerns;

/**
 * Pengganti StripeClient untuk test, supaya tidak memanggil API Stripe sungguhan.
 */
trait FakesStripe
{
    protected object $stripe;

    protected function fakeStripe(): object
    {
        $this->stripe = new class {
            public array $sessions = [];
            public array $refunded = [];
            public object $checkout;
            public object $refunds;

            public function __construct()
            {
                $parent = $this;
                $this->checkout = new class($parent) {
                    public object $sessions;

                    public function __construct($parent)
                    {
                        $this->sessions = new class($parent) {
                            public function __construct(private $parent) {}

                            public function create(array $params): object
                            {
                                $id = 'cs_test_' . count($this->parent->sessions);
                                $session = (object) [
                                    'id' => $id,
                                    'url' => 'https://checkout.stripe.test/' . $id,
                                    'payment_status' => 'unpaid',
                                    'payment_intent' => 'pi_' . $id,
                                    'amount_total' => $params['line_items'][0]['price_data']['unit_amount'] * $params['line_items'][0]['quantity'],
                                    'metadata' => (object) $params['metadata'],
                                    'params' => $params,
                                ];
                                $this->parent->sessions[$id] = $session;

                                return $session;
                            }

                            public function retrieve(string $id): object
                            {
                                return $this->parent->sessions[$id] ?? throw new \RuntimeException('No such session');
                            }
                        };
                    }
                };
                $this->refunds = new class($parent) {
                    public function __construct(private $parent) {}

                    public function create(array $params): object
                    {
                        $this->parent->refunded[] = $params['payment_intent'];

                        return (object) ['id' => 're_test'];
                    }
                };
            }

            public function markPaid(string $id): void
            {
                $this->sessions[$id]->payment_status = 'paid';
            }
        };

        app()->instance('stripe.client', $this->stripe);

        return $this->stripe;
    }
}
