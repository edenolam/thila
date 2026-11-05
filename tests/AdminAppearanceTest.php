<?php

namespace App\Tests;

use App\Entity\Section;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Field\FileFormField;
use Symfony\Component\Validator\Validation;

final class AdminAppearanceTest extends WebTestCase
{
    public function testOfferImageAndColorsCanBeSavedAndReset(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'appearance@example.test']) ?? (new User())->setEmail('appearance@example.test')->setPassword('tests-only');
        $em->persist($user);
        $em->flush();
        $client->loginUser($user);
        $section = $em->getRepository(Section::class)->findOneBy(['code' => 'entrepreneurs']);
        self::assertNotNull($section);
        $id = $section->getId();
        $original = [$section->getTextColor(), $section->getBackgroundColor(), $section->getImage(), $section->getImageAlt()];
        $uploaded = null;
        try {
            $crawler = $client->request('GET', '/admin/section/'.$id.'/edit');
            self::assertSelectorExists('input[type="text"][name="Section[textColor]"][data-color-setting]');
            self::assertSelectorExists('input[name="Section[backgroundColor]"][data-color-setting]');
            self::assertSelectorNotExists('input[name="Section[secondaryButtonLabel]"][required]');
            $form = $crawler->filter('form[name="Section"]')->form([
                'Section[textColor]' => '#ffffff', 'Section[backgroundColor]' => '#234567',
                'Section[imageAlt]' => 'Illustration de l’accompagnement des entrepreneurs',
            ]);
            $file = $form['Section[image][file]'];
            self::assertInstanceOf(FileFormField::class, $file);
            $file->upload(dirname(__DIR__).'/public/assets/reference/entrepreneuriat.jpg');
            $client->submit($form);
            self::assertResponseRedirects();
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $section = $em->getRepository(Section::class)->find($id);
            self::assertNotNull($section);
            $uploaded = $section->getImage();
            self::assertNotNull($uploaded);
            self::assertSame('#ffffff', $section->getTextColor());
            $crawler = $client->request('GET', '/');
            self::assertSelectorExists('.offer-card img.offer-image[alt="Illustration de l’accompagnement des entrepreneurs"]');
            self::assertStringContainsString('background:#234567;', $crawler->filter('.offer-card')->first()->attr('style'));
            self::assertStringContainsString('--custom-text:#ffffff;', $crawler->filter('.offer-card')->first()->attr('style'));
            $crawler = $client->request('GET', '/admin/section/'.$id.'/edit');
            $client->submit($crawler->filter('form[name="Section"]')->form(['Section[textColor]' => '', 'Section[backgroundColor]' => '']));
            self::assertResponseRedirects();
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $section = $em->getRepository(Section::class)->find($id);
            self::assertNotNull($section);
            self::assertNull($section->getTextColor());
            self::assertNull($section->getBackgroundColor());
        } finally {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $section = $em->getRepository(Section::class)->find($id);
            if ($section) {
                $section->setTextColor($original[0])->setBackgroundColor($original[1])->setImage($original[2])->setImageAlt($original[3]);
                $em->flush();
            }
            if ($uploaded && $uploaded !== $original[2]) {
                @unlink(dirname(__DIR__).'/public/uploads/images/'.$uploaded);
            }
        }
    }

    public function testColorValuesRejectCssInjectionAndAllowDefaults(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $section = new Section();
        self::assertCount(0, $validator->validateProperty($section, 'textColor'));
        $section->setTextColor('#123456');
        self::assertCount(0, $validator->validateProperty($section, 'textColor'));
        $section->setTextColor('#123456;background:red');
        self::assertGreaterThan(0, $validator->validateProperty($section, 'textColor')->count());
        self::assertFalse($section->setBackgroundColor('#193e55')->isBackgroundLight());
        self::assertTrue($section->setBackgroundColor('#ffffff')->isBackgroundLight());
    }
}
