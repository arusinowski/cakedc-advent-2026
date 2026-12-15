<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\GiftIdea;
use App\Service\GiftIdeaService;
use App\Service\GiftIdeasUnavailableException;
use Cake\Http\Client;
use Cake\Http\TestSuite\HttpClientTrait;
use Cake\TestSuite\TestCase;

/**
 * The service receives its HTTP client, so the test decides what the
 * "network" answers. No request leaves the machine.
 */
class GiftIdeaServiceTest extends TestCase
{
    use HttpClientTrait;

    private const string URL = 'https://ideas.test/gifts.json';

    public function testFetchDecodesTheIdeas(): void
    {
        $this->mockClientGet(self::URL, $this->newClientResponse(200, [], (string)json_encode([
            ['title' => 'Candy cane', 'price_cents' => 300, 'url' => 'https://shop.test/candy-cane'],
        ])));

        $ideas = new GiftIdeaService(new Client(), self::URL)->fetch();

        $this->assertEquals([new GiftIdea('Candy cane', 300, 'https://shop.test/candy-cane')], $ideas);
    }

    public function testJsonNullIsAnEmptyList(): void
    {
        $this->mockClientGet(self::URL, $this->newClientResponse(200, [], 'null'));

        $this->assertSame([], new GiftIdeaService(new Client(), self::URL)->fetch());
    }

    public function testAnEmptyBodyIsReported(): void
    {
        $this->mockClientGet(self::URL, $this->newClientResponse(200, [], ''));

        $this->expectException(GiftIdeasUnavailableException::class);
        new GiftIdeaService(new Client(), self::URL)->fetch();
    }

    public function testAUrlThatIsNotAWebLinkIsRejectedByTheDecoder(): void
    {
        $this->mockClientGet(self::URL, $this->newClientResponse(200, [], (string)json_encode([
            ['title' => 'Candy cane', 'price_cents' => 300, 'url' => 'javascript:alert(1)'],
        ])));

        $this->expectException(GiftIdeasUnavailableException::class);
        $this->expectExceptionMessageIsOrContains('The url of a gift idea must start with http:// or https://.');
        new GiftIdeaService(new Client(), self::URL)->fetch();
    }

    public function testAnHttpErrorIsReported(): void
    {
        $this->mockClientGet(self::URL, $this->newClientResponse(500, [], 'Internal Server Error'));

        $this->expectException(GiftIdeasUnavailableException::class);
        $this->expectExceptionMessageIsOrContains('The idea service answered 500.');
        new GiftIdeaService(new Client(), self::URL)->fetch();
    }

    public function testInvalidJsonIsReported(): void
    {
        $this->mockClientGet(self::URL, $this->newClientResponse(200, [], '{"title": '));

        $this->expectException(GiftIdeasUnavailableException::class);
        new GiftIdeaService(new Client(), self::URL)->fetch();
    }

    public function testAJsonStringIsNotAList(): void
    {
        $this->mockClientGet(self::URL, $this->newClientResponse(200, [], '"candy"'));

        $this->expectException(GiftIdeasUnavailableException::class);
        $this->expectExceptionMessageIsOrContains('JSON response body must decode to an array or null.');
        new GiftIdeaService(new Client(), self::URL)->fetch();
    }

    public function testAnIdeaWithoutAPriceIsRejectedByTheDecoder(): void
    {
        $this->mockClientGet(self::URL, $this->newClientResponse(200, [], (string)json_encode([
            ['title' => 'Candy cane', 'url' => 'https://shop.test/candy-cane'],
        ])));

        $this->expectException(GiftIdeasUnavailableException::class);
        $this->expectExceptionMessageIsOrContains('A gift idea needs a title, a price_cents and a url.');
        new GiftIdeaService(new Client(), self::URL)->fetch();
    }
}
