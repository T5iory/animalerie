<?php

namespace app\api\v1;

/** Article au format v1 : les champs tels que la base les fournit. */
class ArticlePresenterV1
{
	public static function presenter(array $a): array
	{
		return $a;
	}
}
