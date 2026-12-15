<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Attribute\Configure;
use Cake\Http\Client;
use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use UnexpectedValueException;

/**
 * Asks an external service for gift ideas.
 *
 * The HTTP client and the URL are constructor arguments, so a test can give
 * the client canned responses and never touches the network.
 */
class GiftIdeaService
{
    /**
     * @param \Cake\Http\Client $http The HTTP client.
     * @param string $url The URL that returns a JSON list of ideas.
     */
    public function __construct(
        private Client $http,
        #[Configure('Santa.ideasUrl')]
        private string $url,
    ) {
    }

    /**
     * @return list<\App\Service\GiftIdea>
     * @throws \App\Service\GiftIdeasUnavailableException When the service fails or answers with something else.
     */
    public function fetch(): array
    {
        try {
            // A page view must not wait 30 seconds, the client's default, for a slow service.
            $response = $this->http->get($this->url, [], ['timeout' => 5]);
            if (!$response->isOk()) {
                throw new UnexpectedValueException(
                    sprintf('The idea service answered %d.', $response->getStatusCode()),
                );
            }

            return $response->getJsonAs($this->decode(...));
        } catch (ClientExceptionInterface|JsonException|UnexpectedValueException $e) {
            throw new GiftIdeasUnavailableException($e->getMessage(), previous: $e);
        }
    }

    /**
     * Turns the decoded JSON into value objects, and rejects any other shape.
     *
     * @param array<mixed>|null $data The decoded JSON body.
     * @return list<\App\Service\GiftIdea>
     */
    private function decode(?array $data): array
    {
        $ideas = [];
        foreach ($data ?? [] as $row) {
            if (
                !is_array($row)
                || !is_string($row['title'] ?? null)
                || !is_int($row['price_cents'] ?? null)
                || !is_string($row['url'] ?? null)
            ) {
                throw new UnexpectedValueException('A gift idea needs a title, a price_cents and a url.');
            }
            // The url becomes a link on the ideas page, so `javascript:` and the like are refused.
            if (!preg_match('#^https?://#i', $row['url'])) {
                throw new UnexpectedValueException('The url of a gift idea must start with http:// or https://.');
            }
            $ideas[] = new GiftIdea($row['title'], $row['price_cents'], $row['url']);
        }

        return $ideas;
    }
}
