
<?php
/*!
@file contents_db.php
@brief 
@copyright Copyright (c) 2024 Yamanoi Yasushi.
*/

////////////////////////////////////
//以下、DBクラス使用例

//--------------------------------------------------------------------------------------
///	都道府県クラス
//--------------------------------------------------------------------------------------
class cprefecture extends crecord {
	//--------------------------------------------------------------------------------------
	/*!
	@brief	コンストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __construct() {
		//親クラスのコンストラクタを呼ぶ
		parent::__construct();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての個数を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	個数
	*/
	//--------------------------------------------------------------------------------------
	public function get_all_count($debug){
		//プレースホルダつき
		$query = <<< END_BLOCK
select
count(*)
from
prefecture
where
1
END_BLOCK;
		//空のデータ
		$prep_arr = array();
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		if($row = $this->fetch_assoc()){
			//取得した個数を返す
			return $row['count(*)'];
		}
		else{
			return 0;
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定された範囲の配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$from	抽出開始行
	@param[in]	$limit	抽出数
	@return	配列（2次元配列になる）
	*/
	//--------------------------------------------------------------------------------------
	public function get_all($debug,$from,$limit){
		$arr = array();
		//プレースホルダつき
		$query = <<< END_BLOCK
select
*
from
prefecture
where
1
order by
prefecture_id asc
limit :from, :limit
END_BLOCK;
		$prep_arr = array(
				':from' => (int)$from,
				':limit' => (int)$limit);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		//順次取り出す
		while($row = $this->fetch_assoc()){
			$arr[] = $row;
		}
		//取得した配列を返す
		return $arr;
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$id		ID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt($debug,$id){
		if(!cutil::is_number($id)
		||  $id < 1){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
*
from
prefecture
where
prefecture_id = :prefecture_id
END_BLOCK;
		$prep_arr = array(
				':prefecture_id' => (int)$id
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	デストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __destruct(){
		//親クラスのデストラクタを呼ぶ
		parent::__destruct();
	}
}

//--------------------------------------------------------------------------------------
///	作品
//--------------------------------------------------------------------------------------
class cCreation extends crecord{
	//--------------------------------------------------------------------------------------
	/*!
	@brief	コンストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __construct() {
		//親クラスのコンストラクタを呼ぶ
		parent::__construct();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての個数を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	個数
	*/
	//--------------------------------------------------------------------------------------
	public function get_all_count($debug, $search = '') {
	$query = <<< END_BLOCK
select
count(*) as cnt
from
Creation
where
1
END_BLOCK;

	$prep_arr = array();

	if (!empty($search)) {
		$query .= " AND Creation_name LIKE :search";
		$prep_arr[':search'] = "%" . $search . "%";
	}

	$this->select_query($debug, $query, $prep_arr);

	if ($row = $this->fetch_assoc()) {
		return $row['cnt'];
	} else {
		return 0;
	}
}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定された範囲の配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$from	抽出開始行
	@param[in]	$limit	抽出数
	@return	配列（2次元配列になる）
	*/
	//--------------------------------------------------------------------------------------
	public function get_all($debug, $from, $limit, $search = '', $tug_ids = [], $Creation_Year = -1, $Creation_genre_id = -1) {
    $arr = array();
    $where = 'WHERE 1';
    $prep_arr = array(
        ':from' => (int)$from,
        ':limit' => (int)$limit
    );

    if (!empty($search)) {
        $where .= ' AND Creation_name LIKE :search';
        $prep_arr[':search'] = '%' . $search . '%';
    }

    if ($Creation_genre_id >= 0) {
        $where .= ' AND Creation_genre_id = :genre';
        $prep_arr[':genre'] = $Creation_genre_id;
    }

    if ($Creation_Year >= 0) {
        $where .= ' AND Creation_Year = :year';
        $prep_arr[':year'] = $Creation_Year;
    }

    // Tug_id が複数選ばれている場合
    if (!empty($tug_ids)) {
        // プレースホルダ生成
        $placeholders = [];
        foreach ($tug_ids as $index => $tid) {
            $ph = ":tug_$index";
            $placeholders[] = $ph;
            $prep_arr[$ph] = $tid;
        }
        $in_clause = implode(",", $placeholders);
        $where .= " AND Creation_id IN (
            SELECT Creation_id FROM Creation_Tug_match WHERE Tug_id IN ($in_clause)
        )";
    }

    $query = <<<END_BLOCK
SELECT
    *
FROM
    Creation
{$where}
ORDER BY
    Creation_id ASC
LIMIT :from, :limit
END_BLOCK;

    $this->select_query($debug, $query, $prep_arr);

    while ($row = $this->fetch_assoc()) {
        $arr[] = $row;
    }

    return $arr;
}


	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$id		ID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt($debug,$id){
		if(!cutil::is_number($id)
		||  $id < 1){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
*
from
Creation
where
Creation_id = :Creation_id
END_BLOCK;
		$prep_arr = array(
				':Creation_id' => (int)$id
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	タグとのマッチする配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$id		ID
	@return	配列（2次元配列になる）
	*/
	//--------------------------------------------------------------------------------------
	public function get_all_tugs_match($debug, $id) {
    if(!cutil::is_number($id) || $id < 1){
        return false;
    }

    $query = <<< END_BLOCK
select
*
from
Creation_Tug_match
where
Creation_id = :Creation_id
order by
Tug_id asc
END_BLOCK;

    $prep_arr = array(':Creation_id' => (int)$id);

    $this->select_query($debug, $query, $prep_arr);

    $arr = array();  // ← ここで必ず初期化する

    while($row = $this->fetch_assoc()){
        $arr[] = $row['Tug_id'];
    }

    return $arr;
}


	//--------------------------------------------------------------------------------------
	/*!
	@brief	デストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __destruct(){
		//親クラスのデストラクタを呼ぶ
		parent::__destruct();
	}

	public function get_image_path($debug, $id) {
	if(!cutil::is_number($id) || $id < 1){
		return false;
	}
	$query = <<< END_BLOCK
select
Image_path
from
Creation
where
Creation_id = :Creation_id
END_BLOCK;
	$prep_arr = array(':Creation_id' => (int)$id);
	$this->select_query($debug, $query, $prep_arr);
	if($row = $this->fetch_assoc()){
		return $row['Image_path'];
	}
	return false;
}

}

//--------------------------------------------------------------------------------------
///	聖地聖地
//--------------------------------------------------------------------------------------
class cHolyland extends crecord{
	//--------------------------------------------------------------------------------------
	/*!
	@brief	コンストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __construct() {
		//親クラスのコンストラクタを呼ぶ
		parent::__construct();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての個数を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	個数
	*/
	//--------------------------------------------------------------------------------------
	public function get_all_count($debug, $search = '') {
	$query = <<< END_BLOCK
select
count(*) as cnt
from
Holyland
where
1
END_BLOCK;

	$prep_arr = array();

	if (!empty($search)) {
		$query .= " AND Holyland_name LIKE :search";
		$prep_arr[':search'] = "%" . $search . "%";
	}

	$this->select_query($debug, $query, $prep_arr);

	if ($row = $this->fetch_assoc()) {
		return $row['cnt'];
	} else {
		return 0;
	}
}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定された範囲の配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$from	抽出開始行
	@param[in]	$limit	抽出数
	@return	配列（2次元配列になる）
	*/
	//--------------------------------------------------------------------------------------
	public function get_all($debug, $from, $limit, $search = '', $prefecture = 0, $creation_id = 0, $there = -1){
    $arr = array();
    $where = 'WHERE 1';
    $prep_arr = array(
        ':from' => (int)$from,
        ':limit' => (int)$limit
    );

    if (!empty($search)) {
        $where .= ' AND Holyland_name LIKE :search';
        $prep_arr[':search'] = '%' . $search . '%';
    }
    if ($prefecture > 0) {
        $where .= ' AND Holyland_prefecture = :prefecture';
        $prep_arr[':prefecture'] = $prefecture;
    }
    if ($creation_id > 0) {
        $where .= ' AND Holyland_Creation_id = :creation_id';
        $prep_arr[':creation_id'] = $creation_id;
    }
    if ($there === 0 || $there === 1) {
        $where .= ' AND Holyland_there = :there';
        $prep_arr[':there'] = $there;
    }

    $query = <<<END_BLOCK
SELECT
*
FROM
Holyland
{$where}
ORDER BY
Holyland_id ASC
LIMIT :from, :limit
END_BLOCK;

    $this->select_query($debug, $query, $prep_arr);

    while ($row = $this->fetch_assoc()) {
        $arr[] = $row;
    }
    return $arr;
}

	
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$id		ID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt($debug,$id){
		if(!cutil::is_number($id)
		||  $id < 1){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
Holyland.*,prefecture.*
from
Holyland,prefecture
where
Holyland.Holyland_prefecture = prefecture.prefecture_id
and
Holyland.Holyland_id = :Holyland_id
END_BLOCK;
		$prep_arr = array(
				':Holyland_id' => (int)$id
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}

	public function get_tgt_Creation($debug,$id){
		if(!cutil::is_number($id)
		||  $id < 1){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
Holyland.*,Creation.*
from
Holyland,Creation
where
Holyland.Holyland_Creation_id = Creation.Creation_id
and
Holyland.Holyland_id = :Holyland_id
END_BLOCK;
		$prep_arr = array(
				':Holyland_id' => (int)$id
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	デストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __destruct(){
		//親クラスのデストラクタを呼ぶ
		parent::__destruct();
	}

	public function get_image_path($debug, $id) {
	if(!cutil::is_number($id) || $id < 1){
		return false;
	}
	$query = <<< END_BLOCK
select
Image_path
from
Holyland
where
Holyland_id = :Holyland_id
END_BLOCK;
	$prep_arr = array(':Holyland_id' => (int)$id);
	$this->select_query($debug, $query, $prep_arr);
	if($row = $this->fetch_assoc()){
		return $row['Image_path'];
	}
	return false;
}

}

//--------------------------------------------------------------------------------------
///	タグクラス
//--------------------------------------------------------------------------------------
class cTugs extends crecord {
	//--------------------------------------------------------------------------------------
	/*!
	@brief	コンストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __construct() {
		//親クラスのコンストラクタを呼ぶ
		parent::__construct();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての個数を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	個数
	*/
	//--------------------------------------------------------------------------------------
	public function get_all_count($debug){
		//プレースホルダつき
		$query = <<< END_BLOCK
select
count(*)
from
Tug
where
1
END_BLOCK;
		//空のデータ
		$prep_arr = array();
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		if($row = $this->fetch_assoc()){
			//取得した個数を返す
			return $row['count(*)'];
		}
		else{
			return 0;
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	配列（2次元配列になる）
	*/
	//--------------------------------------------------------------------------------------
	public function get_all($debug){
		$arr = array();
		//プレースホルダつき
		$query = <<< END_BLOCK
select
*
from
Tug
where
1
order by
Tug_id asc
END_BLOCK;
		//空のデータ
		$prep_arr = array();
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		//順次取り出す
		while($row = $this->fetch_assoc()){
			$arr[] = $row;
		}
		//取得した配列を返す
		return $arr;
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$id		ID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt($debug,$id){
		if(!cutil::is_number($id)
		||  $id < 1){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
*
from
Tug
where
Tug_id = :Tug_id
END_BLOCK;
		$prep_arr = array(
				':Tug_id' => (int)$id
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	デストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __destruct(){
		//親クラスのデストラクタを呼ぶ
		parent::__destruct();
	}
}



//--------------------------------------------------------------------------------------
///	フルーツクラス
//--------------------------------------------------------------------------------------
class cfruits extends crecord {
	//--------------------------------------------------------------------------------------
	/*!
	@brief	コンストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __construct() {
		//親クラスのコンストラクタを呼ぶ
		parent::__construct();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての個数を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	個数
	*/
	//--------------------------------------------------------------------------------------
	public function get_all_count($debug){
		//プレースホルダつき
		$query = <<< END_BLOCK
select
count(*)
from
fruits
where
1
END_BLOCK;
		//空のデータ
		$prep_arr = array();
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		if($row = $this->fetch_assoc()){
			//取得した個数を返す
			return $row['count(*)'];
		}
		else{
			return 0;
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	配列（2次元配列になる）
	*/
	//--------------------------------------------------------------------------------------
	public function get_all($debug){
		$arr = array();
		//プレースホルダつき
		$query = <<< END_BLOCK
select
*
from
fruits
where
1
order by
fruits_id asc
END_BLOCK;
		//空のデータ
		$prep_arr = array();
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		//順次取り出す
		while($row = $this->fetch_assoc()){
			$arr[] = $row;
		}
		//取得した配列を返す
		return $arr;
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$id		ID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt($debug,$id){
		if(!cutil::is_number($id)
		||  $id < 1){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
*
from
fruits
where
fruits_id = :fruits_id
END_BLOCK;
		$prep_arr = array(
				':fruits_id' => (int)$id
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	デストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __destruct(){
		//親クラスのデストラクタを呼ぶ
		parent::__destruct();
	}
}

//--------------------------------------------------------------------------------------
///	メンバークラス
//--------------------------------------------------------------------------------------
class cmember extends crecord {
	//--------------------------------------------------------------------------------------
	/*!
	@brief	コンストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __construct() {
		//親クラスのコンストラクタを呼ぶ
		parent::__construct();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての個数を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	個数
	*/
	//--------------------------------------------------------------------------------------
	public function get_all_count($debug){
		//プレースホルダつき
		$query = <<< END_BLOCK
select
count(*)
from
member
END_BLOCK;
		//空のデータ
		$prep_arr = array();
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		if($row = $this->fetch_assoc()){
			//取得した個数を返す
			return $row['count(*)'];
		}
		else{
			return 0;
		}
	}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたログインIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$loginid		ログインID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt_login($debug,$loginid){
		if($loginid == ''){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
member.*
from
member
where
member_login = :member_login
END_BLOCK;
		$prep_arr = array(
				':member_login' => (string)$loginid
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定された範囲の配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$from	抽出開始行
	@param[in]	$limit	抽出数
	@return	配列（2次元配列になる）
	*/
	//--------------------------------------------------------------------------------------
	public function get_all($debug,$from,$limit){
		$arr = array();
		//プレースホルダつき
		$query = <<< END_BLOCK
select
member.*
from
member
order by
member.member_id asc
limit :from, :limit
END_BLOCK;
		$prep_arr = array(
				':from' => (int)$from,
				':limit' => (int)$limit);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		//順次取り出す
		while($row = $this->fetch_assoc()){
			$arr[] = $row;
		}
		//取得した配列を返す
		return $arr;
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$id		ID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt($debug,$id){
	if(!cutil::is_number($id) || $id < 1){
		//falseを返す
		return false;
	}
	//プレースホルダつき
	$query = <<< END_BLOCK
select
member.*
from
member
where
member.member_id = :member_id
END_BLOCK;
	$prep_arr = array(
		':member_id' => (int)$id
	);
	//親クラスのselect_query()メンバ関数を呼ぶ
	$this->select_query(
		$debug,			//デバッグ表示するかどうか
		$query,			//プレースホルダつきSQL
		$prep_arr		//データの配列
	);
	return $this->fetch_assoc();
}

	
	//--------------------------------------------------------------------------------------
	/*!
	@brief	デストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __destruct(){
		//親クラスのデストラクタを呼ぶ
		parent::__destruct();
	}
}

//--------------------------------------------------------------------------------------
/// 管理者クラス
//--------------------------------------------------------------------------------------
class cadmin_master extends crecord {
	//--------------------------------------------------------------------------------------
	/*!
	@brief	コンストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __construct() {
		//親クラスのコンストラクタを呼ぶ
		parent::__construct();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての個数を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	個数
	*/
	//--------------------------------------------------------------------------------------
	public function get_all_count($debug){
		//プレースホルダつき
		$query = <<< END_BLOCK
select
count(*)
from
admin_master
where
1
END_BLOCK;
		//空のデータ
		$prep_arr = array();
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		if($row = $this->fetch_assoc()){
			//取得した個数を返す
			return $row['count(*)'];
		}
		else{
			return 0;
		}
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	すべての配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@return	配列（2次元配列になる）
	*/
	//--------------------------------------------------------------------------------------
	public function get_all($debug){
		$arr = array();
		//プレースホルダつき
		$query = <<< END_BLOCK
select
admin_master.*
from
admin_master
where
1
order by
admin_master.admin_master_id asc
END_BLOCK;
		//空のデータ
		$prep_arr = array();
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		//順次取り出す
		while($row = $this->fetch_assoc()){
			$arr[] = $row;
		}
		//取得した配列を返す
		return $arr;
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$id		ID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt($debug,$id){
		if(!cutil::is_number($id)
		||  $id < 1){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
admin_master.*
from
admin_master
where
admin_master.admin_master_id = :admin_master_id
END_BLOCK;
		$prep_arr = array(
				':admin_master_id' => (int)$id
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}
	//--------------------------------------------------------------------------------------
	/*!
	@brief	指定されたログインIDの配列を得る
	@param[in]	$debug	デバッグ出力をするかどうか
	@param[in]	$loginid		ログインID
	@return	配列（1次元配列になる）空の場合はfalse
	*/
	//--------------------------------------------------------------------------------------
	public function get_tgt_login($debug,$loginid){
		if($loginid == ''){
			//falseを返す
			return false;
		}
		//プレースホルダつき
		$query = <<< END_BLOCK
select
admin_master.*
from
admin_master
where
admin_login = :admin_login
END_BLOCK;
		$prep_arr = array(
				':admin_login' => (string)$loginid
		);
		//親クラスのselect_query()メンバ関数を呼ぶ
		$this->select_query(
			$debug,			//デバッグ表示するかどうか
			$query,			//プレースホルダつきSQL
			$prep_arr		//データの配列
		);
		return $this->fetch_assoc();
	}

	//--------------------------------------------------------------------------------------
	/*!
	@brief	デストラクタ
	*/
	//--------------------------------------------------------------------------------------
	public function __destruct(){
		//親クラスのデストラクタを呼ぶ
		parent::__destruct();
	}
}

//--------------------------------------------------------------------------------------
/// ニュースクラス
//--------------------------------------------------------------------------------------
class cnews extends crecord {

	public function __construct() {
		parent::__construct();
	}

	//--------------------------------------------------------------------------------------
	/// すべての個数を得る
	//--------------------------------------------------------------------------------------
	public function get_all_count($debug){
		$query = <<< END_BLOCK
select
count(*)
from
News
END_BLOCK;

		$prep_arr = array();

		$this->select_query($debug, $query, $prep_arr);

		if($row = $this->fetch_assoc()){
			return $row['count(*)'];
		}else{
			return 0;
		}
	}

	//--------------------------------------------------------------------------------------
	/// すべてのニュースを取得（ページネーション対応）
	//--------------------------------------------------------------------------------------
	public function get_all($debug, $from = 0, $limit = 100){
		$arr = array();

		$query = <<< END_BLOCK
select
News.*
from
News
order by
News.News_id desc
limit :from, :limit
END_BLOCK;

		$prep_arr = array(
			':from' => (int)$from,
			':limit' => (int)$limit
		);

		$this->select_query($debug, $query, $prep_arr);

		while($row = $this->fetch_assoc()){
			$arr[] = $row;
		}
		return $arr;
	}

	//--------------------------------------------------------------------------------------
	/// 指定されたニュースIDのデータを取得
	//--------------------------------------------------------------------------------------
	public function get_tgt($debug, $id){
		if(!cutil::is_number($id) || $id < 1){
			return false;
		}

		$query = <<< END_BLOCK
select
News.*
from
News
where
News.News_id = :News_id
END_BLOCK;

		$prep_arr = array(
			':News_id' => (int)$id
		);

		$this->select_query($debug, $query, $prep_arr);

		return $this->fetch_assoc();
	}

	//--------------------------------------------------------------------------------------
	/// デストラクタ
	//--------------------------------------------------------------------------------------
	public function __destruct(){
		parent::__destruct();
	}
}
