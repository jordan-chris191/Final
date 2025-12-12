<?php

namespace App\Controller;

use App\Entity\Orders;
use App\Entity\OrderItem;
use App\Form\OrderType;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Service\ActivityLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/order')]
class OrderController extends AbstractController
{
    private ActivityLogger $logger;

    public function __construct(ActivityLogger $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/new', name: 'order_new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        ProductRepository $productRepository
    ): Response {
        $order = new Orders();

        $form = $this->createForm(OrderType::class, $order);

        $form->handleRequest($request);

        $productId = $request->query->get('productId');
        if ($productId) {
            $product = $productRepository->find($productId);
            if ($product) {
                $item = new OrderItem();
                $item->setProduct($product);
                $item->setQuantity(1);
                $order->addItem($item);
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            // Set the current user as order user
            $order->setUser($this->getUser());

            // Set price for each item at order time
            foreach ($order->getItems() as $item) {
                $item->setPrice($item->getProduct()->getPrice());
                $item->setOrder($order); // important for bidirectional relation
            }

            $em->persist($order);
            $em->flush();

            $this->logger->log('Create', 'Order created: Order #'.$order->getId().' by '.$this->getUser()->getUserIdentifier());

            $this->addFlash('success', 'Order created successfully!');

            return $this->redirectToRoute('order_list');
        }

        return $this->render('order/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/', name: 'order_list')]
    public function list(OrderRepository $orderRepository): Response
    {
        $orders = $orderRepository->findByUser($this->getUser());

        return $this->render('order/list.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/{id}/edit', name: 'order_edit')]
    public function edit(Orders $order, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $oldStatus = $order->getStatus();

        $form = $this->createForm(OrderType::class, $order, [
            'is_admin' => true
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $order->setUpdatedAt(new \DateTime());
            $em->flush();
            
            $this->logger->log(
                'Update', 
                'Order #'.$order->getId().' status changed from "'.$oldStatus.'" to "'.$order->getStatus().'"'
            );

            $this->addFlash('success', 'Order updated successfully!');
            return $this->redirectToRoute('admin_order_list');
        }

        return $this->render('order/edit.html.twig', [
            'form' => $form->createView(),
            'order' => $order,
        ]);
    }

    #[Route('/admin/orders', name: 'admin_order_list')]
    public function adminList(OrderRepository $orderRepository): Response
    {
        // Only admins can access
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Fetch all orders (ordered by newest first)
        $orders = $orderRepository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('order/admin_list.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/shop', name: 'order_shop')]
    public function shop(ProductRepository $productRepository): Response
    {
        $products = $productRepository->findAll(); // or filter as needed

        return $this->render('order/shop.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/{id}', name: 'order_show')]
    public function show(Orders $order): Response
    {
        if (!$this->isGranted('ROLE_ADMIN') && $order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot view this order.');
        }

        return $this->render('order/show.html.twig', [
            'order' => $order,
        ]);
    }
}